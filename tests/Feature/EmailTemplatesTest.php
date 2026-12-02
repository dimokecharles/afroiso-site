<?php

namespace Tests\Feature;

use App\Mail\ApplicationMessage;
use App\Mail\AssignmentMessage;
use App\Mail\CertificateIssued;
use App\Mail\EnquiryReceived;
use App\Mail\EnquiryReply;
use App\Mail\OrderMessage;
use App\Mail\StudentNotice;
use App\Mail\StudentPasswordReset;
use App\Models\Application;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Student;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailTemplatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_email_renders_in_the_shared_frame(): void
    {
        $course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
        $student = Student::create(['name' => 'Tendai Ncube', 'email' => 'tendai@example.com', 'phone' => '+263 77 000 0000', 'password' => 'correct-horse-9']);
        $order = Order::create(['type' => 'enrolment', 'course_id' => $course->id, 'description' => 'Internal Auditor', 'customer_name' => 'Tendai Ncube', 'customer_email' => 'tendai@example.com', 'amount' => 250]);
        $order->forceFill(['paid_at' => now()])->save();
        $application = Application::create(['student_id' => $student->id, 'course_id' => $course->id, 'order_id' => $order->id, 'review_note' => "Please send a clearer copy of your ID.\nThank you."]);
        $assignment = $course->assignments()->create(['title' => 'Audit plan', 'max_mark' => 50, 'pass_mark' => 60, 'is_published' => true]);
        $submission = Submission::create(['assignment_id' => $assignment->id, 'student_id' => $student->id, 'original_name' => 'plan.pdf', 'path' => 'submissions/1/plan.pdf', 'mime' => 'application/pdf', 'size' => 1000, 'mark' => 40, 'feedback' => 'Good work <b>overall</b>.']);
        $certificate = Certificate::create(['number' => 'AFI-CMP-2026-0001', 'holder_name' => 'Tendai Ncube', 'course_title' => 'Internal Auditor', 'issued_on' => '2026-12-01', 'status' => 'valid', 'student_id' => $student->id, 'course_id' => $course->id]);
        $enquiry = Enquiry::create(['name' => 'Rudo Moyo', 'email' => 'rudo@example.com', 'subject' => 'Training', 'message' => 'Do you train on site?']);
        $reply = $enquiry->messages()->create(['direction' => 'out', 'body' => 'Yes, we do.']);

        $mails = [];
        foreach (['code', 'office', 'needs-info', 'approved', 'rejected', 'welcome', 'received'] as $kind) {
            $mails['application ' . $kind] = new ApplicationMessage($application, $kind, $kind === 'code' ? '123456' : null);
        }
        foreach (['placed', 'receipt', 'invoice'] as $kind) {
            $mails['order ' . $kind] = new OrderMessage($order, $kind);
        }
        foreach (['handed-in', 'resubmit', 'marked'] as $kind) {
            $mails['assignment ' . $kind] = new AssignmentMessage($submission, $kind);
        }
        $mails['certificate'] = new CertificateIssued($certificate);
        $mails['enquiry'] = new EnquiryReceived($enquiry);
        $mails['reply'] = new EnquiryReply($enquiry, $reply);
        $mails['reset'] = new StudentPasswordReset($student, 'https://example.com/reset/abc');
        $mails['notice'] = new StudentNotice('A new announcement', "Line one\nLine two", 'Open the portal', 'https://example.com/portal', $student, true);

        foreach ($mails as $name => $mail) {
            $html = $mail->render();
            $this->assertStringContainsString('images/logo.jpg', $html, $name);
            $this->assertStringContainsString('AfroISO Institute &amp; Consultants', $html, $name);
            $this->assertStringNotContainsString('@include', $html, $name);
            $this->assertStringNotContainsString('@section', $html, $name);
        }

        $this->assertStringContainsString('123456', $mails['application code']->render());
        $this->assertStringContainsString('View and pay your invoice', $mails['application approved']->render());
        $this->assertStringContainsString("Please send a clearer copy of your ID.<br />\nThank you.", $mails['application needs-info']->render());
        $this->assertStringContainsString('Paid on', $mails['order receipt']->render());
        $this->assertStringContainsString('40 out of 50 (80%)', $mails['assignment marked']->render());
        // Words typed by people are shown as text, never run as HTML.
        $this->assertStringContainsString('Good work &lt;b&gt;overall&lt;/b&gt;.', $mails['assignment resubmit']->render());
        $this->assertStringContainsString('https://example.com/reset/abc', $mails['reset']->render());
        $this->assertStringContainsString('switch off announcement and reminder emails', $mails['notice']->render());
        // Staff notices carry the staff footer, not the public address block.
        $this->assertStringContainsString('automatic notice for AfroISO staff', $mails['enquiry']->render());
        $this->assertStringNotContainsString('automatic notice for AfroISO staff', $mails['certificate']->render());
    }
}
