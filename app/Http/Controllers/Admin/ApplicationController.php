<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ApplicationMessage;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/** Student applications: review the details and documents, then approve, ask for more, or decline. */
class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $status = array_key_exists((string) $request->query('status'), Application::STATUSES) ? $request->query('status') : null;

        return view('admin.applications.index', [
            'applications' => Application::with(['student', 'course', 'intake'])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest()
                ->paginate(30)
                ->withQueryString(),
            'status' => $status,
            'counts' => Application::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Application $application)
    {
        return view('admin.applications.show', ['application' => $application->load(['student', 'course', 'intake', 'order', 'documents', 'reviewer'])]);
    }

    public function update(Request $request, Application $application)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,needs-info,reject'],
            'review_note' => ['nullable', 'required_if:action,needs-info', 'string', 'max:3000'],
        ], ['review_note.required_if' => 'Say what the student needs to send.']);

        abort_unless($application->isOpen(), 422);
        $review = ['review_note' => $data['review_note'] ?? null, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()];

        if ($data['action'] === 'approve' && $application->team_seat_id) {
            // The place was paid for with a team package, so the student is enrolled straight away.
            $application->update($review + ['status' => 'enrolled', 'order_id' => $application->teamSeat?->purchase?->order_id]);
            $application->student->activate();
            $sent = $this->send($application, 'welcome');

            return back()->with('status', 'Application approved. The place is covered by a team package, so the student is enrolled and their portal account is open.' . $this->emailNote($sent, 'A welcome email was sent.'));
        }

        if ($data['action'] === 'approve') {
            $fee = $application->fee();
            if ($fee === null) {
                return back()->withErrors('This course has no fee set, so an invoice cannot be raised. Set the fee on the course or intake first.');
            }

            $student = $application->student;
            $order = Order::create([
                'type' => 'enrolment',
                'course_id' => $application->course_id,
                'intake_id' => $application->intake_id,
                'description' => $application->course->title . ($application->intake ? ' (starting ' . $application->intake->starts_on->format('j F Y') . ')' : ''),
                'customer_name' => $student->name,
                'customer_email' => $student->email,
                'customer_phone' => $student->phone,
                'organisation' => $application->is_sponsored ? $student->employer : null,
                'amount' => $fee,
            ]);
            $application->update($review + ['status' => 'approved', 'order_id' => $order->id]);
            $sent = $this->send($application, 'approved');

            return back()->with('status', 'Application approved and invoice ' . $order->reference . ' raised.' . $this->emailNote($sent, 'The pay link was emailed to the student.'));
        }

        if ($data['action'] === 'needs-info') {
            $application->update($review + ['status' => 'needs-info']);
            $sent = $this->send($application, 'needs-info');

            return back()->with('status', 'The application is waiting for the student.' . $this->emailNote($sent, 'Your request was emailed to the student.'));
        }

        $application->update($review + ['status' => 'rejected']);
        $sent = $this->send($application, 'rejected');

        return back()->with('status', 'Application declined.' . $this->emailNote($sent, 'The student was told by email.'));
    }

    /** Open one uploaded document. Only staff with the applications area reach this. */
    public function document(Application $application, ApplicationDocument $document)
    {
        abort_unless($document->application_id === $application->id && Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->response($document->path, $document->original_name, ['Content-Type' => $document->mime ?: 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function send(Application $application, string $kind): bool
    {
        try {
            Mail::to($application->student->email)->send(new ApplicationMessage($application->fresh(['student', 'course', 'intake', 'order']), $kind));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Application email could not be sent: ' . $e->getMessage());

            return false;
        }
    }

    private function emailNote(bool $sent, string $ok): string
    {
        return ' ' . ($sent ? $ok : 'The email could not be sent, so please contact the student yourself.');
    }
}
