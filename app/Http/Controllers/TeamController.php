<?php

namespace App\Http\Controllers;

use App\Mail\StudentNotice;
use App\Models\Order;
use App\Models\TeamPackage;
use App\Models\TeamPurchase;
use App\Models\TeamSeat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Team packages: a company buys seats on a course, then invites its staff from a private page. */
class TeamController extends Controller
{
    public function show(TeamPackage $package)
    {
        abort_unless($package->is_active && $package->course?->is_published, 404);

        return view('team.buy', ['package' => $package->load('course')]);
    }

    public function store(Request $request, TeamPackage $package)
    {
        abort_unless($package->is_active && $package->course?->is_published, 404);

        if ($request->filled('website')) {
            return redirect()->route('home');
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:160'],
            'customer_phone' => ['nullable', 'string', 'max:60'],
            'organisation' => ['required', 'string', 'max:160'],
            'accept' => ['accepted'],
        ], ['accept.accepted' => 'Please confirm that you accept the terms and the refund policy.']);
        unset($data['accept']);

        $order = Order::create($data + [
            'type' => 'team',
            'course_id' => $package->course_id,
            'team_package_id' => $package->id,
            'description' => $package->title . ': ' . $package->seats . ' seats on ' . $package->course->title,
            'amount' => $package->price,
        ]);

        try {
            Mail::to(config('afroiso.office_email'))->send(new \App\Mail\OrderMessage($order, 'placed'));
        } catch (\Throwable $e) {
            Log::warning('Order email could not be sent: ' . $e->getMessage());
        }

        return redirect()->route('pay.show', ['order' => $order->token]);
    }

    /** The buyer's private page: who has a seat, and where they stand. */
    public function manage(TeamPurchase $purchase)
    {
        return view('team.manage', ['purchase' => $purchase->load(['course', 'order', 'members.application'])]);
    }

    public function invite(Request $request, TeamPurchase $purchase)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'email' => ['required', 'email', 'max:160']]);
        $email = strtolower(trim($data['email']));

        if ($purchase->seatsLeft() === 0) {
            return back()->withErrors(['email' => 'Every seat in this package has been given out.']);
        }
        if ($purchase->members()->where('email', $email)->exists()) {
            return back()->withErrors(['email' => 'That email address already has a seat.']);
        }

        $seat = $purchase->members()->create(['name' => $data['name'], 'email' => $email]);
        $sent = $this->sendInvite($seat);

        return back()->with('status', $data['name'] . ' was given a seat. ' . ($sent ? 'The invitation was emailed to ' . $email . '.' : 'The invitation email could not be sent, so copy their link from the list and send it yourself.'));
    }

    public function resend(TeamPurchase $purchase, TeamSeat $seat)
    {
        abort_unless($seat->team_purchase_id === $purchase->id && ! $seat->isUsed(), 404);

        return back()->with('status', $this->sendInvite($seat) ? 'The invitation was sent again to ' . $seat->email . '.' : 'The invitation email could not be sent. Copy the link and send it yourself.');
    }

    /** Take a seat back from someone who has not registered, so it can be given to someone else. */
    public function remove(TeamPurchase $purchase, TeamSeat $seat)
    {
        abort_unless($seat->team_purchase_id === $purchase->id, 404);

        if ($seat->isUsed()) {
            return back()->withErrors(['email' => $seat->name . ' has already registered, so the seat cannot be taken back here. Contact our office.']);
        }

        $seat->delete();

        return back()->with('status', 'The seat was freed.');
    }

    private function sendInvite(TeamSeat $seat): bool
    {
        $purchase = $seat->purchase;

        try {
            Mail::to($seat->email)->send(new StudentNotice(
                'Your place on ' . $purchase->course->title,
                'Dear ' . $seat->name . ",\n\n" . ($purchase->order->organisation ?: 'Your organisation') . ' has paid for your place on ' . $purchase->course->title . ' with ' . config('afroiso.name') . ".\n\nPlease complete your registration. You will be asked for your details and a copy of your ID and highest qualification. There is nothing for you to pay.",
                'Complete my registration',
                $seat->registerUrl(),
            ));

            return ! in_array(config('mail.default'), ['log', 'array'], true);
        } catch (\Throwable $e) {
            Log::warning('Team invitation could not be sent: ' . $e->getMessage());

            return false;
        }
    }
}
