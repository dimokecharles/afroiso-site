<?php

namespace Tests\Feature;

use App\Mail\CertificateIssued;
use App\Models\Application;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompletionCertificateTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private array $lessons;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
        $module = $this->course->modules()->create(['title' => 'Module 1']);
        $this->lessons = [$module->lessons()->create(['title' => 'Lesson one', 'position' => 1]), $module->lessons()->create(['title' => 'Lesson two', 'position' => 2])];
    }

    private function student(string $email = 'tendai@example.com', string $status = 'enrolled'): Student
    {
        $student = Student::create(['name' => 'Tendai Ncube', 'email' => $email, 'password' => 'correct-horse-9']);
        $student->activate();
        Application::create(['student_id' => $student->id, 'course_id' => $this->course->id, 'status' => $status]);

        return $student;
    }

    private function quiz()
    {
        $quiz = $this->course->quizzes()->create(['title' => 'Final quiz', 'pass_mark' => 100, 'is_published' => true]);
        $question = $quiz->questions()->create(['text' => 'Pick the right one']);
        $question->options()->createMany([['text' => 'Right', 'is_correct' => true], ['text' => 'Wrong', 'is_correct' => false]]);

        return $quiz;
    }

    private function answer($quiz, bool $right): array
    {
        $question = $quiz->questions()->with('options')->first();

        return ['answers' => [$question->id => $question->options->firstWhere('is_correct', $right)->id]];
    }

    public function test_finishing_the_lessons_of_a_lessons_only_course_issues_the_certificate(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')->post('/student/lessons/' . $this->lessons[0]->id . '/complete');
        $this->assertSame(0, Certificate::count());
        $this->actingAs($student, 'student')->post('/student/lessons/' . $this->lessons[1]->id . '/complete')->assertRedirect('/student/courses/internal-auditor');

        $certificate = Certificate::first();
        $this->assertSame('AFI-CMP-' . now()->format('Y') . '-' . str_pad((string) $certificate->id, 4, '0', STR_PAD_LEFT), $certificate->number);
        $this->assertSame(['Tendai Ncube', 'Internal Auditor', 'valid', $student->id, $this->course->id], [$certificate->holder_name, $certificate->course_title, $certificate->status, $certificate->student_id, $certificate->course_id]);
        $this->assertNotNull(Application::first()->completed_at);
        Mail::assertSent(CertificateIssued::class, fn ($mail) => $mail->hasTo('tendai@example.com'));

        // Undoing and redoing a lesson does not issue a second certificate.
        $this->actingAs($student, 'student')->post('/student/lessons/' . $this->lessons[1]->id . '/complete', ['undo' => 1]);
        $this->actingAs($student, 'student')->post('/student/lessons/' . $this->lessons[1]->id . '/complete');
        $this->assertSame(1, Certificate::count());

        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertSee('You have completed this course')->assertSee($certificate->number);
        $this->actingAs($student, 'student')->get('/student')->assertOk()->assertSee('My certificates')->assertSee($certificate->number);
        $this->actingAs($student, 'student')->get('/student/certificates/' . $certificate->id)
            ->assertOk()->assertSee('Certificate of Completion')->assertSee('Tendai Ncube')->assertSee($certificate->number)
            ->assertSee('Completed 2 lessons')->assertSee('Director, Afro ISO Institute')->assertSee('Scan to verify this certificate')->assertSee('cert__verify', false);

        // The signatory names come from Website text, or from the course's facilitator.
        $facilitator = User::factory()->create(['role' => 'facilitator', 'name' => 'Farai Marker']);
        $facilitator->facilitatedCourses()->sync([$this->course->id]);
        \App\Support\SiteText::set('certificate.director', 'N. S. Ndlovu');
        $this->actingAs($student, 'student')->get('/student/certificates/' . $certificate->id)->assertOk()->assertSee('Farai Marker')->assertSee('N. S. Ndlovu');
        // The public Verify page confirms it.
        $this->get('/verify?number=' . $certificate->number)->assertOk()->assertSee('This certificate is valid')->assertSee('Tendai Ncube');
    }

    public function test_quizzes_and_assignments_must_be_passed_too(): void
    {
        $quiz = $this->quiz();
        $assignment = $this->course->assignments()->create(['title' => 'Audit plan', 'max_mark' => 10, 'pass_mark' => 50, 'is_published' => true]);
        $this->course->quizzes()->create(['title' => 'Hidden quiz', 'pass_mark' => 50, 'is_published' => false]);
        $student = $this->student();
        $admin = User::factory()->create();

        foreach ($this->lessons as $lesson) {
            $this->actingAs($student, 'student')->post('/student/lessons/' . $lesson->id . '/complete');
        }
        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertSee('Lessons completed: 2 of 2')->assertSee('Quizzes passed: 0 of 1')->assertSee('Assignments passed: 0 of 1');
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answer($quiz, false));
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answer($quiz, true));
        $this->assertSame(0, Certificate::count());

        $this->actingAs($student, 'student')->post('/student/assignments/' . $assignment->id, ['file' => UploadedFile::fake()->create('plan.pdf', 50, 'application/pdf')]);
        $submission = $assignment->submissions()->first();
        $this->actingAs($admin, 'web')->put('/admin/marking/' . $submission->id, ['action' => 'mark', 'mark' => 8])->assertRedirect();

        $this->assertSame(1, Certificate::count());
        Mail::assertSent(CertificateIssued::class);
        $this->actingAs($admin, 'web')->get('/admin/courses/internal-auditor/progress')->assertOk()->assertSee('Issued ' . now()->format('j M Y'));
        $this->actingAs($admin, 'web')->get('/admin/certificates')->assertOk()->assertSee(Certificate::first()->number);
    }

    public function test_a_failed_assignment_does_not_complete_the_course(): void
    {
        $assignment = $this->course->assignments()->create(['title' => 'Audit plan', 'max_mark' => 10, 'pass_mark' => 50, 'is_published' => true]);
        $student = $this->student();
        foreach ($this->lessons as $lesson) {
            $this->actingAs($student, 'student')->post('/student/lessons/' . $lesson->id . '/complete');
        }
        $this->actingAs($student, 'student')->post('/student/assignments/' . $assignment->id, ['file' => UploadedFile::fake()->create('plan.pdf', 50, 'application/pdf')]);
        $this->actingAs(User::factory()->create(), 'web')->put('/admin/marking/' . $assignment->submissions()->first()->id, ['action' => 'mark', 'mark' => 4]);

        $this->assertSame(0, Certificate::count());
    }

    public function test_certificate_page_is_private_and_closes_when_withdrawn(): void
    {
        $student = $this->student();
        foreach ($this->lessons as $lesson) {
            $this->actingAs($student, 'student')->post('/student/lessons/' . $lesson->id . '/complete');
        }
        $certificate = Certificate::first();
        $other = $this->student('other@example.com');
        auth('student')->logout();

        $this->get('/student/certificates/' . $certificate->id)->assertRedirect('/student/login');
        $this->actingAs($other, 'student')->get('/student/certificates/' . $certificate->id)->assertStatus(403);

        $certificate->update(['status' => 'revoked']);
        $this->actingAs($student, 'student')->get('/student/certificates/' . $certificate->id)->assertNotFound();
        $this->actingAs($student, 'student')->get('/student')->assertOk()->assertDontSee('My certificates');
    }
}
