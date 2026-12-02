<?php

namespace App\Http\Controllers;

use App\Mail\OrderMessage;
use App\Models\Course;
use App\Models\Intake;
use App\Models\Order;
use App\Models\Publication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Enrol on a course or buy a publication, then pay on the order's private pay page.
 * Consulting invoices are created in the admin panel and use the same pay page.
 */
class CheckoutController extends Controller
{
    public function enrol(Course $course)
    {
        abort_unless($course->is_published, 404);

        if ($course->fee === null) {
            return redirect()->route('contact', ['subject' => 'Enrol: ' . $course->title, 'interest' => 'A training course']);
        }

        return view('checkout.form', [
            'heading' => 'Enrol on this course',
            'eyebrow' => 'Enrolment',
            'itemTitle' => $course->title,
            'itemLines' => ['Delivery' => $course->delivery, 'Start date' => $course->startLabel(), 'Fee' => $course->feeLabel()],
            'intakes' => $course->upcomingIntakes()->get(),
            'course' => $course,
            'action' => route('enrol.store', $course),
            'enquiryLink' => route('contact', ['subject' => 'Enrol: ' . $course->title, 'interest' => 'A training course']),
            'cover' => null,
        ]);
    }

    public function storeEnrolment(Request $request, Course $course)
    {
        abort_unless($course->is_published && $course->fee !== null, 404);

        // A course with open intakes is enrolled on by intake; one without uses the date on the course itself.
        $intake = null;
        if ($course->upcomingIntakes()->exists()) {
            $intake = Intake::where('course_id', $course->id)->find((int) $request->input('intake_id'));

            if (! $intake || ! $intake->canEnrol()) {
                return back()->withInput()->withErrors(['intake_id' => $intake && $intake->isFull() ? 'That intake is full. Please choose another date.' : 'Please choose the intake you want to join.']);
            }
        }

        $starts = $intake ? $intake->starts_on->format('j F Y') : ($course->start_date ? $course->startLabel() : null);

        return $this->placeOrder($request, [
            'type' => 'enrolment',
            'course_id' => $course->id,
            'intake_id' => $intake?->id,
            'description' => $course->title . ($starts ? ' (starting ' . $starts . ')' : ''),
            'amount' => $intake?->fee ?? $course->fee,
        ]);
    }

    public function buy(Publication $publication)
    {
        abort_unless($publication->is_published, 404);

        if ($publication->price === null) {
            return redirect()->route('contact', ['subject' => 'Order: ' . $publication->title, 'interest' => 'Ordering a book or magazine']);
        }

        return view('checkout.form', [
            'heading' => 'Buy this ' . strtolower($publication->typeLabel()),
            'eyebrow' => 'Checkout',
            'itemTitle' => $publication->title,
            'itemLines' => ['Type' => $publication->typeLabel(), 'Price' => $publication->priceLabel()],
            'action' => route('buy.store', $publication),
            'enquiryLink' => route('contact', ['subject' => 'Order: ' . $publication->title, 'interest' => 'Ordering a book or magazine']),
            'cover' => $publication->cover_path,
        ]);
    }

    public function storeOrder(Request $request, Publication $publication)
    {
        abort_unless($publication->is_published && $publication->price !== null, 404);

        return $this->placeOrder($request, [
            'type' => 'publication',
            'publication_id' => $publication->id,
            'description' => $publication->title,
            'amount' => $publication->price,
        ]);
    }

    public function show(Order $order)
    {
        return view('checkout.pay', ['order' => $order, 'gateway' => $this->gateway()]);
    }

    public function pay(Request $request, Order $order)
    {
        if (! $order->canBePaid()) {
            return redirect()->route('pay.show', ['order' => $order->token]);
        }

        // The test gateway only exists on the UAT site. It stands in for the real payment provider until that is connected.
        if ($this->gateway() === 'test') {
            if ($request->input('outcome') === 'fail') {
                $order->update(['status' => 'failed', 'gateway' => 'test']);

                return redirect()->route('pay.show', ['order' => $order->token])->with('payment', 'failed');
            }

            $order->markPaid('test', 'TEST-' . strtoupper(substr($order->token, 0, 10)));
            $this->send($order->customer_email, new OrderMessage($order, 'receipt'));

            return redirect()->route('pay.show', ['order' => $order->token])->with('payment', 'paid');
        }

        return redirect()->route('pay.show', ['order' => $order->token]);
    }

    /** Apply or remove a coupon code on an order that is still to be paid. */
    public function coupon(Request $request, Order $order)
    {
        abort_unless($order->canBePaid(), 403);

        if ($request->boolean('remove')) {
            $order->removeCoupon();

            return redirect()->route('pay.show', ['order' => $order->token])->with('status', 'The coupon code was removed.');
        }

        $code = strtoupper(trim((string) $request->validate(['code' => ['required', 'string', 'max:40']])['code']));
        $coupon = \App\Models\Coupon::where('code', $code)->first();
        $problem = $coupon ? $coupon->problemFor($order) : 'That coupon code was not recognised.';

        if ($problem) {
            return back()->withErrors(['code' => $problem]);
        }

        $order->applyCoupon($coupon);

        return redirect()->route('pay.show', ['order' => $order->token])->with('status', 'Coupon applied: ' . $coupon->label() . '.');
    }

    /** A coupon that covers the whole price: there is nothing to pay, so the order is completed. */
    public function free(Order $order)
    {
        abort_unless($order->canBePaid() && (float) $order->amount <= 0 && $order->coupon_code, 403);

        $order->markPaid('coupon', $order->coupon_code);
        $this->send($order->customer_email, new OrderMessage($order, 'receipt'));

        return redirect()->route('pay.show', ['order' => $order->token]);
    }

    /** Proof of a bank transfer: a PDF or a photo, kept privately for staff to check. */
    public function proof(Request $request, Order $order)
    {
        abort_unless($order->canBePaid(), 403);
        $request->validate(['proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096']], ['proof.required' => 'Choose the file that shows your payment.']);

        if ($order->proof_path) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($order->proof_path);
        }

        $file = $request->file('proof');
        $order->update(['proof_path' => $file->store('proofs/' . $order->id, 'local'), 'proof_name' => mb_substr($file->getClientOriginalName(), 0, 200), 'proof_uploaded_at' => now()]);
        $this->send(config('afroiso.office_email'), new OrderMessage($order, 'placed'));

        return redirect()->route('pay.show', ['order' => $order->token])->with('status', 'Thank you. We received your proof of payment and will confirm once it has been checked against our bank account.');
    }

    private function placeOrder(Request $request, array $item)
    {
        // Spam bots fill in the hidden "website" field; real visitors never see it.
        if ($request->filled('website')) {
            return redirect()->route('home');
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:160'],
            'customer_phone' => ['nullable', 'string', 'max:60'],
            'organisation' => ['nullable', 'string', 'max:160'],
            'accept' => ['accepted'],
        ], ['accept.accepted' => 'Please confirm that you accept the terms and the refund policy.']);
        unset($data['accept']);

        $order = Order::create($data + $item);
        $this->send(config('afroiso.office_email'), new OrderMessage($order, 'placed'));

        return redirect()->route('pay.show', ['order' => $order->token]);
    }

    private function gateway(): string
    {
        $gateway = (string) config('afroiso.payment_gateway', 'none');

        return $gateway === 'test' && ! config('afroiso.uat') ? 'none' : $gateway;
    }

    private function send(string $to, OrderMessage $message): void
    {
        try {
            Mail::to($to)->send($message);
        } catch (\Throwable $e) {
            // The order is saved either way; only the email failed.
            Log::warning('Order email could not be sent: ' . $e->getMessage());
        }
    }
}
