<?php

namespace Tests\Feature;

use App\Mail\AssignmentMessage;
use App\Models\Application;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Student;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssignmentTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private Course $other;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
        $this->other = Course::create(['title' => 'Food Safety', 'slug' => 'food-safety', 'fee' => 100, 'delivery' => 'E-learning', 'is_published' => true]);
    }

    private function student(string $email = 'tendai@example.com', ?Course $course = null): Student
    {
        $student = Student::create(['name' => 'Tendai Ncube', 'email' => $email, 'password' => 'correct-horse-9']);
        $student->activate();
        Application::create(['student_id' => $student->id, 'course_id' => ($course ?? $this->course)->id, 'status' => 'enrolled']);

        return $student;
    }

    private function assignment(?Course $course = null, array $extra = []): Assignment
    {
        return ($course ?? $this->course)->assignments()->create($extra + ['title' => 'Audit plan', 'instructions' => "## Task\n\nWrite an audit plan.", 'max_mark' => 50, 'pass_mark' => 60, 'is_published' => true]);
    }

    private function facilitator(array $courses, string $email = 'facilitator@example.com'): User
    {
        $user = User::factory()->create(['role' => 'facilitator', 'email' => $email]);
        $user->facilitatedCourses()->sync(collect($courses)->pluck('id')->all());

        return $user;
    }

    private function handIn(Student $student, Assignment $assignment, string $name = 'plan.pdf'): Submission
    {
        $this->actingAs($student, 'student')->post('/student/assignments/' . $assignment->id, ['file' => UploadedFile::fake()->create($name, 200, 'application/pdf'), 'comment' => 'My first try'])->assertRedirect();

        return Submission::latest('id')->first();
    }

    public function test_staff_create_assignments_and_link_facilitators_to_courses(): void
    {
        $editor = User::factory()->create(['role' => 'content']);
        $module = $this->course->modules()->create(['title' => 'Module 1']);

        $this->actingAs($editor, 'web')->get('/admin/courses/internal-auditor/assignments/create?module=' . $module->id)->assertOk()->assertSee('After Module 1');
        $this->actingAs($editor, 'web')->post('/admin/courses/internal-auditor/assignments', ['title' => 'Audit plan', 'module_id' => $module->id, 'max_mark' => 50, 'pass_mark' => 60, 'instructions' => 'Write a plan.', 'is_published' => 1])->assertRedirect();
        $assignment = Assignment::first();
        $this->assertTrue($assignment->is_published);
        $this->actingAs($editor, 'web')->get('/admin/courses/internal-auditor/content')->assertOk()->assertSee('Assignment: Audit plan');
        $this->actingAs($editor, 'web')->get('/admin/assignments/' . $assignment->id . '/edit')->assertOk()->assertSee('Write a plan.');
        $this->actingAs($editor, 'web')->get('/admin/marking')->assertStatus(403);

        $admin = User::factory()->create();
        $this->actingAs($admin, 'web')->get('/admin/staff/create')->assertOk()->assertSee('Courses this person marks')->assertSee('Facilitator');
        $this->actingAs($admin, 'web')->post('/admin/staff', ['name' => 'Farai Marker', 'email' => 'farai@example.com', 'role' => 'facilitator', 'is_active' => 1, 'password' => 'long-password-123', 'courses' => [$this->course->id]])->assertRedirect();
        $farai = User::where('email', 'farai@example.com')->first();
        $this->assertSame([$this->course->id], $farai->facilitatedCourseIds());

        // Changing the role away from facilitator removes the course links.
        $this->actingAs($admin, 'web')->put('/admin/staff/' . $farai->id, ['name' => 'Farai Marker', 'email' => 'farai@example.com', 'role' => 'sales', 'is_active' => 1, 'courses' => [$this->course->id]])->assertRedirect();
        $this->assertSame([], $farai->fresh()->facilitatedCourseIds());
    }

    public function test_student_hands_in_and_facilitator_marks(): void
    {
        $assignment = $this->assignment();
        $student = $this->student();
        $facilitator = $this->facilitator([$this->course]);

        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertSee('Assignment: Audit plan')->assertSee('To hand in');
        $this->actingAs($student, 'student')->get('/student/assignments/' . $assignment->id)->assertOk()->assertSee('<h2>Task</h2>', false)->assertSee('Hand in your work');
        $this->actingAs($student, 'student')->post('/student/assignments/' . $assignment->id, [])->assertSessionHasErrors('file');
        $this->actingAs($student, 'student')->post('/student/assignments/' . $assignment->id, ['file' => UploadedFile::fake()->create('run.exe', 10)])->assertSessionHasErrors('file');

        $submission = $this->handIn($student, $assignment);
        Storage::disk('local')->assertExists($submission->path);
        Mail::assertSent(AssignmentMessage::class, fn ($mail) => $mail->kind === 'handed-in' && $mail->hasTo('facilitator@example.com'));
        // Nothing more can be handed in while it waits for a mark.
        $this->actingAs($student, 'student')->get('/student/assignments/' . $assignment->id)->assertOk()->assertSee('Waiting to be marked')->assertDontSee('Hand in your work');
        $this->actingAs($student, 'student')->post('/student/assignments/' . $assignment->id, ['file' => UploadedFile::fake()->create('again.pdf', 10, 'application/pdf')])->assertStatus(403);
        $this->actingAs($student, 'student')->get('/student/submissions/' . $submission->id . '/file')->assertOk()->assertDownload('plan.pdf');

        $this->actingAs($facilitator, 'web')->get('/admin')->assertRedirect('/admin/marking');
        $this->actingAs($facilitator, 'web')->get('/admin/marking')->assertOk()->assertSee('Tendai Ncube')->assertSee('1 assignment is waiting');
        $this->actingAs($facilitator, 'web')->get('/admin/marking/' . $submission->id)->assertOk()->assertSee('My first try')->assertSee('plan.pdf')->assertSee('Save mark');
        $this->actingAs($facilitator, 'web')->get('/admin/marking/' . $submission->id . '/file')->assertOk()->assertDownload('plan.pdf');

        $this->actingAs($facilitator, 'web')->put('/admin/marking/' . $submission->id, ['action' => 'mark'])->assertSessionHasErrors('mark');
        $this->actingAs($facilitator, 'web')->put('/admin/marking/' . $submission->id, ['action' => 'mark', 'mark' => 51])->assertSessionHasErrors('mark');
        $this->actingAs($facilitator, 'web')->put('/admin/marking/' . $submission->id, ['action' => 'resubmit'])->assertSessionHasErrors('feedback');
        $this->actingAs($facilitator, 'web')->put('/admin/marking/' . $submission->id, ['action' => 'resubmit', 'feedback' => 'Add the audit scope.'])->assertRedirect('/admin/marking');
        $this->assertSame('resubmit', $submission->fresh()->status);
        Mail::assertSent(AssignmentMessage::class, fn ($mail) => $mail->kind === 'resubmit' && $mail->hasTo('tendai@example.com'));

        $this->actingAs($student, 'student')->get('/student/assignments/' . $assignment->id)->assertOk()->assertSee('Add the audit scope.')->assertSee('Hand in your work again');
        $second = $this->handIn($student, $assignment, 'plan-v2.pdf');
        $this->actingAs($facilitator, 'web')->put('/admin/marking/' . $second->id, ['action' => 'mark', 'mark' => 40, 'feedback' => 'Clear and complete.'])->assertRedirect('/admin/marking');

        $second->refresh();
        $this->assertSame(['marked', 40, 80, true], [$second->status, $second->mark, $second->percent(), $second->passed()]);
        $this->assertSame($facilitator->id, $second->marked_by);
        Mail::assertSent(AssignmentMessage::class, fn ($mail) => $mail->kind === 'marked');
        // A mark cannot be changed by sending the form again.
        $this->actingAs($facilitator, 'web')->put('/admin/marking/' . $second->id, ['action' => 'mark', 'mark' => 10])->assertStatus(422);

        $this->actingAs($student, 'student')->get('/student/assignments/' . $assignment->id)->assertOk()->assertSee('40 out of 50')->assertSee('Clear and complete.')->assertDontSee('Hand in your work again');
        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertSee('Passed, 80%');
    }

    public function test_facilitator_only_sees_their_own_courses(): void
    {
        $mine = $this->handIn($this->student('a@example.com'), $this->assignment());
        $theirs = $this->handIn($this->student('b@example.com', $this->other), $this->assignment($this->other, ['title' => 'Hygiene report']));
        $facilitator = $this->facilitator([$this->course]);
        $unlinked = $this->facilitator([], 'new@example.com');

        $this->actingAs($facilitator, 'web')->get('/admin/marking')->assertOk()->assertSee('Audit plan')->assertDontSee('Hygiene report');
        $this->actingAs($facilitator, 'web')->get('/admin/marking/' . $theirs->id)->assertStatus(403);
        $this->actingAs($facilitator, 'web')->get('/admin/marking/' . $theirs->id . '/file')->assertStatus(403);
        $this->actingAs($facilitator, 'web')->put('/admin/marking/' . $theirs->id, ['action' => 'mark', 'mark' => 10])->assertStatus(403);
        $this->actingAs($facilitator, 'web')->get('/admin/courses')->assertStatus(403);
        $this->actingAs($facilitator, 'web')->get('/admin/orders')->assertStatus(403);

        $this->actingAs($unlinked, 'web')->get('/admin/marking')->assertOk()->assertSee('not linked to any course')->assertDontSee('Audit plan');
        $this->actingAs(User::factory()->create(), 'web')->get('/admin/marking')->assertOk()->assertSee('Audit plan')->assertSee('Hygiene report');
        $this->assertSame('submitted', $mine->fresh()->status);
    }

    public function test_assignments_and_files_are_closed_to_other_students(): void
    {
        $assignment = $this->assignment();
        $hidden = $this->assignment(null, ['title' => 'Hidden work', 'is_published' => false]);
        $student = $this->student();
        $submission = $this->handIn($student, $assignment);
        $classmate = $this->student('classmate@example.com');
        $outsider = $this->student('outsider@example.com', $this->other);
        auth('student')->logout();

        $this->get('/student/assignments/' . $assignment->id)->assertRedirect('/student/login');
        $this->actingAs($outsider, 'student')->get('/student/assignments/' . $assignment->id)->assertStatus(403);
        $this->actingAs($classmate, 'student')->get('/student/submissions/' . $submission->id . '/file')->assertStatus(403);
        $this->actingAs($student, 'student')->get('/student/assignments/' . $hidden->id)->assertNotFound();
        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertDontSee('Hidden work');
    }

    public function test_office_is_told_when_a_course_has_no_facilitator(): void
    {
        $this->handIn($this->student(), $this->assignment());
        Mail::assertSent(AssignmentMessage::class, fn ($mail) => $mail->kind === 'handed-in' && $mail->hasTo(config('afroiso.office_email')));
    }
}
