<?php

namespace Tests\Feature;

use App\Mail\EnquiryReply;
use App\Mail\StudentNotice;
use App\Models\Announcement;
use App\Models\Application;
use App\Models\Course;
use App\Models\Enquiry;
use App\Models\LessonProgress;
use App\Models\Order;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LearningMessagesNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private Course $other;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
        $this->other = Course::create(['title' => 'Food Safety', 'slug' => 'food-safety', 'fee' => 100, 'delivery' => 'E-learning', 'is_published' => true]);
    }

    private function student(string $email, ?Course $course = null, string $name = 'Tendai Ncube'): Student
    {
        $student = Student::create(['name' => $name, 'email' => $email, 'password' => 'correct-horse-9']);
        $student->activate();
        if ($course) {
            Application::create(['student_id' => $student->id, 'course_id' => $course->id, 'status' => 'enrolled']);
        }

        return $student;
    }

    private function facilitator(array $courses, string $email = 'facilitator@example.com'): User
    {
        $user = User::factory()->create(['role' => 'facilitator', 'email' => $email, 'name' => 'Farai Marker']);
        $user->facilitatedCourses()->sync(collect($courses)->pluck('id')->all());

        return $user;
    }

    // Learning analytics

    public function test_learning_analytics_shows_activity_completion_and_pass_rates(): void
    {
        $module = $this->course->modules()->create(['title' => 'Module 1']);
        $lessons = [$module->lessons()->create(['title' => 'One']), $module->lessons()->create(['title' => 'Two'])];
        $quiz = $this->course->quizzes()->create(['title' => 'Quiz', 'pass_mark' => 50, 'is_published' => true]);

        $finished = $this->student('finished@example.com', $this->course);
        $halfway = $this->student('halfway@example.com', $this->course);
        $this->student('idle@example.com', $this->course);
        $this->student('idle2@example.com', $this->course);
        foreach ($lessons as $lesson) {
            LessonProgress::create(['student_id' => $finished->id, 'lesson_id' => $lesson->id, 'completed_at' => now()]);
        }
        LessonProgress::create(['student_id' => $halfway->id, 'lesson_id' => $lessons[0]->id, 'completed_at' => now()]);
        Application::where('student_id', $finished->id)->update(['completed_at' => now()]);
        $quiz->attempts()->create(['student_id' => $finished->id, 'score' => 0, 'total' => 1, 'percent' => 0, 'passed' => false]);
        $quiz->attempts()->create(['student_id' => $finished->id, 'score' => 1, 'total' => 1, 'percent' => 100, 'passed' => true]);
        $quiz->attempts()->create(['student_id' => $halfway->id, 'score' => 0, 'total' => 1, 'percent' => 0, 'passed' => false]);
        $finished->forceFill(['last_seen_at' => now()->subDays(2)])->save();
        $halfway->forceFill(['last_seen_at' => now()->subDays(20)])->save();

        $this->actingAs(User::factory()->create(['role' => 'sales']), 'web')->get('/admin/learning')
            ->assertOk()
            ->assertSee('Learning analytics')
            ->assertSeeInOrder(['Enrolled students', '4', 'Active students', '2', '1 in the last 7 days', 'Completion rate', '25%'])
            // Course row: enrolled 4, active 2, started 2, average progress 38%, completed 1 (25%), quiz pass rate 50% of 2.
            ->assertSeeInOrder(['Internal Auditor', '38%', '1 (25%)', '50% of 2 taken', 'No data yet'])
            ->assertSee('Food Safety');
        $this->actingAs(User::factory()->create(['role' => 'content']), 'web')->get('/admin/learning')->assertStatus(403);
    }

    public function test_opening_the_portal_records_activity_and_a_switched_off_student_is_signed_out(): void
    {
        $student = $this->student('tendai@example.com', $this->course);
        $this->assertNull($student->last_seen_at);

        $this->actingAs($student, 'student')->get('/student')->assertOk();
        $this->assertNotNull($student->fresh()->last_seen_at);

        $student->forceFill(['is_active' => false])->save();
        $this->actingAs($student->fresh(), 'student')->get('/student')->assertRedirect('/student/login');
        $this->assertGuest('student');
    }

    // Messages

    public function test_student_writes_to_the_facilitator_and_reads_the_reply(): void
    {
        $student = $this->student('tendai@example.com', $this->course);
        $facilitator = $this->facilitator([$this->course]);
        $stranger = $this->facilitator([$this->other], 'stranger@example.com');

        $this->actingAs($student, 'student')->get('/student/messages')->assertOk()->assertSee('Facilitator: Internal Auditor')->assertDontSee('Facilitator: Food Safety');
        $this->actingAs($student, 'student')->post('/student/messages', ['course_id' => $this->course->id, 'subject' => 'Clause 9.2 question', 'body' => 'How often must we audit?'])->assertRedirect();

        $conversation = Enquiry::first();
        $this->assertSame([$student->id, $this->course->id, 'contacted', true], [$conversation->student_id, $conversation->course_id, $conversation->status, $conversation->awaiting_reply]);
        Mail::assertSent(StudentNotice::class, fn ($mail) => $mail->hasTo('facilitator@example.com') && str_contains($mail->text, 'How often must we audit?'));

        // The facilitator for the course sees it; another facilitator does not.
        $this->actingAs($facilitator, 'web')->get('/admin/student-messages')->assertOk()->assertSee('Clause 9.2 question')->assertSee('1 conversation is waiting');
        $this->actingAs($stranger, 'web')->get('/admin/student-messages')->assertOk()->assertDontSee('Clause 9.2 question');
        $this->actingAs($stranger, 'web')->get('/admin/student-messages/' . $conversation->id)->assertStatus(403);
        $this->actingAs($stranger, 'web')->post('/admin/student-messages/' . $conversation->id, ['body' => 'Hello'])->assertStatus(403);

        $this->actingAs($facilitator, 'web')->get('/admin/student-messages/' . $conversation->id)->assertOk()->assertSee('How often must we audit?');
        $this->actingAs($facilitator, 'web')->post('/admin/student-messages/' . $conversation->id, ['body' => 'At planned intervals.'])->assertRedirect();
        $this->assertFalse($conversation->fresh()->awaiting_reply);
        Mail::assertSent(EnquiryReply::class, fn ($mail) => $mail->hasTo('tendai@example.com'));

        $this->actingAs($student, 'student')->get('/student/messages/' . $conversation->id)->assertOk()->assertSee('At planned intervals.')->assertSee('Farai Marker');
        $this->actingAs($student, 'student')->post('/student/messages/' . $conversation->id, ['body' => 'Thank you.'])->assertRedirect();
        $this->assertTrue($conversation->fresh()->awaiting_reply);
        $this->assertSame(2, $conversation->messages()->count());
        $this->actingAs($student, 'student')->get('/student/messages')->assertOk()->assertSee('Waiting for a reply')->assertSee('3 messages');
    }

    public function test_messages_to_the_office_sit_in_the_message_box_but_not_in_the_leads(): void
    {
        $student = $this->student('tendai@example.com', $this->course);
        $facilitator = $this->facilitator([$this->course]);
        // A course the student is not enrolled on is ignored, so the message goes to the office.
        $this->actingAs($student, 'student')->post('/student/messages', ['course_id' => $this->other->id, 'subject' => 'Receipt please', 'body' => 'Can I have my receipt?'])->assertRedirect();

        $conversation = Enquiry::first();
        $this->assertNull($conversation->course_id);
        Mail::assertSent(StudentNotice::class, fn ($mail) => $mail->hasTo(config('afroiso.office_email')));

        $admin = User::factory()->create();
        $this->actingAs($admin, 'web')->get('/admin/messages')->assertOk()->assertSee('Receipt please');
        $this->actingAs($admin, 'web')->get('/admin/enquiries/' . $conversation->id)->assertOk()->assertSee('student portal');
        $this->actingAs($admin, 'web')->get('/admin/enquiries')->assertOk()->assertDontSee('Receipt please');
        $this->actingAs($admin, 'web')->post('/admin/enquiries/' . $conversation->id . '/reply', ['body' => 'Attached.'])->assertRedirect();
        $this->actingAs($student, 'student')->get('/student/messages/' . $conversation->id)->assertOk()->assertSee('Attached.');
        // Office conversations are not shown to facilitators.
        $this->actingAs($facilitator, 'web')->get('/admin/student-messages/' . $conversation->id)->assertStatus(403);
    }

    public function test_a_student_cannot_open_another_students_conversation(): void
    {
        $student = $this->student('tendai@example.com', $this->course);
        $this->actingAs($student, 'student')->post('/student/messages', ['subject' => 'Private', 'body' => 'Mine only']);
        $conversation = Enquiry::first();
        $other = $this->student('other@example.com', $this->course);

        $this->actingAs($other, 'student')->get('/student/messages/' . $conversation->id)->assertStatus(403);
        $this->actingAs($other, 'student')->post('/student/messages/' . $conversation->id, ['body' => 'Hi'])->assertStatus(403);
        $this->actingAs($other, 'student')->get('/student/messages')->assertOk()->assertDontSee('Private');
    }

    // Announcements

    public function test_announcements_reach_the_right_students_in_the_portal_and_by_email(): void
    {
        $enrolled = $this->student('enrolled@example.com', $this->course);
        $muted = $this->student('muted@example.com', $this->course);
        $muted->update(['notify_email' => false]);
        $elsewhere = $this->student('elsewhere@example.com', $this->other);
        $facilitator = $this->facilitator([$this->course]);

        $this->actingAs($facilitator, 'web')->get('/admin/announcements')->assertOk()->assertSee('Students enrolled on Internal Auditor')->assertDontSee('All students with a portal account');
        $this->actingAs($facilitator, 'web')->post('/admin/announcements', ['title' => 'No course chosen', 'body' => 'x'])->assertSessionHasErrors('course_id');
        $this->actingAs($facilitator, 'web')->post('/admin/announcements', ['course_id' => $this->other->id, 'title' => 'Not mine', 'body' => 'x'])->assertStatus(403);
        $this->actingAs($facilitator, 'web')->post('/admin/announcements', ['course_id' => $this->course->id, 'title' => 'Live session on Friday', 'body' => 'Join at 10:00.'])->assertRedirect('/admin/announcements');

        $announcement = Announcement::first();
        $this->assertSame(1, $announcement->emailed_count);
        Mail::assertSent(StudentNotice::class, fn ($mail) => $mail->hasTo('enrolled@example.com') && $mail->heading === 'Live session on Friday');
        Mail::assertNotSent(StudentNotice::class, fn ($mail) => $mail->hasTo('muted@example.com') || $mail->hasTo('elsewhere@example.com'));

        // In the portal: shown with a "new" count to the course's students, including the one with emails off.
        $this->assertSame(1, $muted->unreadAnnouncements());
        $this->actingAs($muted, 'student')->get('/student')->assertOk()->assertSee('1 new');
        $this->actingAs($muted, 'student')->get('/student/announcements')->assertOk()->assertSee('Live session on Friday')->assertSee('Join at 10:00.');
        $this->assertSame(0, $muted->fresh()->unreadAnnouncements());
        $this->actingAs($elsewhere, 'student')->get('/student/announcements')->assertOk()->assertDontSee('Live session on Friday');

        // An administrator can write to everyone.
        $this->actingAs(User::factory()->create(), 'web')->post('/admin/announcements', ['title' => 'Office closed', 'body' => 'Closed on 25 December.'])->assertRedirect();
        $this->actingAs($elsewhere, 'student')->get('/student/announcements')->assertOk()->assertSee('Office closed');
        $this->actingAs($facilitator, 'web')->delete('/admin/announcements/' . Announcement::latest('id')->first()->id)->assertStatus(403);
        $this->actingAs($facilitator, 'web')->delete('/admin/announcements/' . $announcement->id)->assertRedirect();
        $this->assertSame(1, Announcement::count());
    }

    public function test_student_can_switch_announcement_emails_off(): void
    {
        $student = $this->student('tendai@example.com', $this->course);
        $this->assertTrue($student->notify_email);

        $this->actingAs($student, 'student')->get('/student/profile')->assertOk()->assertSee('Email me announcements and reminders');
        $this->actingAs($student, 'student')->put('/student/profile', ['phone' => '1', 'address' => 'A', 'country' => 'Zimbabwe'])->assertRedirect();
        $this->assertFalse($student->fresh()->notify_email);
        $this->actingAs($student, 'student')->put('/student/profile', ['phone' => '1', 'address' => 'A', 'country' => 'Zimbabwe', 'notify_email' => 1]);
        $this->assertTrue($student->fresh()->notify_email);
    }

    // Reminders

    public function test_daily_reminders_chase_unpaid_invoices_and_quiet_students_once(): void
    {
        $module = $this->course->modules()->create(['title' => 'Module 1']);
        $module->lessons()->create(['title' => 'One']);

        // Approved four days ago and not paid.
        $applicant = Student::create(['name' => 'Rudo Moyo', 'email' => 'rudo@example.com', 'password' => 'correct-horse-9']);
        $order = Order::create(['type' => 'enrolment', 'course_id' => $this->course->id, 'description' => 'Internal Auditor', 'customer_name' => 'Rudo Moyo', 'customer_email' => 'rudo@example.com', 'amount' => 250]);
        $unpaid = Application::create(['student_id' => $applicant->id, 'course_id' => $this->course->id, 'status' => 'approved', 'order_id' => $order->id, 'reviewed_at' => now()->subDays(4)]);
        // Approved yesterday: too soon.
        $recent = Student::create(['name' => 'New Person', 'email' => 'new@example.com', 'password' => 'correct-horse-9']);
        $recentOrder = Order::create(['type' => 'enrolment', 'course_id' => $this->course->id, 'description' => 'Internal Auditor', 'customer_name' => 'New Person', 'customer_email' => 'new@example.com', 'amount' => 250]);
        Application::create(['student_id' => $recent->id, 'course_id' => $this->course->id, 'status' => 'approved', 'order_id' => $recentOrder->id, 'reviewed_at' => now()->subDay()]);

        $quiet = $this->student('quiet@example.com', $this->course);
        $quiet->forceFill(['last_seen_at' => now()->subDays(10)])->save();
        $busy = $this->student('busy@example.com', $this->course);
        $busy->forceFill(['last_seen_at' => now()->subDay()])->save();
        $muted = $this->student('muted@example.com', $this->course);
        $muted->forceFill(['last_seen_at' => now()->subDays(10), 'notify_email' => false])->save();
        $done = $this->student('done@example.com', $this->course);
        $done->forceFill(['last_seen_at' => now()->subDays(30)])->save();
        Application::where('student_id', $done->id)->update(['completed_at' => now()]);

        $this->artisan('afroiso:reminders')->expectsOutput('1 payment reminders and 1 course reminders sent.')->assertExitCode(0);

        Mail::assertSent(StudentNotice::class, fn ($mail) => $mail->hasTo('rudo@example.com') && str_contains($mail->heading, 'invoice'));
        Mail::assertSent(StudentNotice::class, fn ($mail) => $mail->hasTo('quiet@example.com') && str_contains($mail->heading, 'Your course is waiting'));
        Mail::assertSent(StudentNotice::class, 2);
        $this->assertNotNull($unpaid->fresh()->payment_reminded_at);
        $this->assertNotNull($quiet->fresh()->last_reminded_at);

        // Running it again the same day sends nothing more.
        $this->artisan('afroiso:reminders')->expectsOutput('0 payment reminders and 0 course reminders sent.');
        Mail::assertSent(StudentNotice::class, 2);
    }
}
