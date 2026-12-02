<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CoursePageIdentitySequenceTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
    }

    private function student(array $extra = []): Student
    {
        $student = Student::create($extra + ['name' => 'Tendai Ncube', 'email' => 'tendai@example.com', 'password' => 'correct-horse-9']);
        $student->activate();
        Application::create(['student_id' => $student->id, 'course_id' => $this->course->id, 'status' => 'enrolled']);

        return $student;
    }

    public function test_course_page_shows_outcomes_requirements_questions_and_the_public_curriculum(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'content']), 'web')->put('/admin/courses/internal-auditor', [
            'title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'delivery' => 'E-learning', 'fee' => 250, 'is_published' => 1, 'is_sequential' => 1,
            'outcomes' => "- Plan an internal audit\nWrite a nonconformity <b>report</b>\n\n",
            'requirements' => 'A device with internet',
            'faqs' => "How long is the course?\nAbout six weeks.\nYou study at your own pace.\n\nIs there an exam?\nYes, a final quiz.\n\nA question with no answer",
        ])->assertRedirect();
        auth()->logout();

        $course = $this->course->fresh();
        $this->assertTrue($course->is_sequential);
        $this->assertSame(['Plan an internal audit', 'Write a nonconformity <b>report</b>'], $course->lines('outcomes'));
        $this->assertCount(2, $course->faqList());

        $module = $course->modules()->create(['title' => 'Module 1: Audit principles', 'position' => 1]);
        $module->lessons()->create(['title' => 'What is an audit?', 'minutes' => 30, 'body' => 'Private lesson text', 'position' => 1]);
        $module->lessons()->create(['title' => 'Unpublished draft', 'is_published' => false, 'position' => 2]);
        $module->quizzes()->create(['course_id' => $course->id, 'title' => 'Module 1 check', 'pass_mark' => 70, 'is_published' => true, 'time_limit' => 20]);
        $course->assignments()->create(['title' => 'Audit report', 'is_published' => true]);
        $course->modules()->create(['title' => 'Empty module', 'position' => 2]);

        $this->get('/courses/internal-auditor')
            ->assertOk()
            ->assertSee('What you will learn')->assertSee('Plan an internal audit')->assertSee('Write a nonconformity <b>report</b>')
            ->assertSee('Requirements')->assertSee('A device with internet')
            ->assertSee('Course curriculum')->assertSee('1 module, 1 lesson')->assertSee('Module 1: Audit principles')->assertSee('What is an audit?')
            ->assertSee('Quiz: Module 1 check')->assertSee('Final assessment')->assertSee('Assignment: Audit report')
            ->assertSee('How long is the course?')->assertSee('You study at your own pace.')
            ->assertDontSee('Unpublished draft')->assertDontSee('Empty module')->assertDontSee('Private lesson text')->assertDontSee('A question with no answer');
    }

    public function test_course_page_without_extras_shows_no_empty_sections(): void
    {
        $this->get('/courses/internal-auditor')->assertOk()->assertDontSee('What you will learn')->assertDontSee('Course curriculum')->assertDontSee('Questions and answers');
    }

    public function test_identity_number_is_shown_to_staff_the_student_and_on_the_certificate(): void
    {
        $student = $this->student(['id_type' => 'passport', 'id_number' => 'FN123456', 'qualification_level' => 'masters', 'qualification_institution' => 'NUST', 'qualification_year' => 2015]);
        $application = Application::first();
        $certificate = Certificate::create(['number' => 'AFI-CMP-2026-0001', 'holder_name' => 'Tendai Ncube', 'course_title' => 'Internal Auditor', 'issued_on' => '2026-12-01', 'status' => 'valid', 'student_id' => $student->id, 'course_id' => $this->course->id]);

        $this->actingAs(User::factory()->create(), 'web')->get('/admin/applications/' . $application->id)->assertOk()->assertSee('Passport number')->assertSee('FN123456')->assertSee("Master's degree, NUST (2015)", false);
        $this->actingAs($student, 'student')->get('/student/profile')->assertOk()->assertSee('FN123456');
        $this->actingAs($student, 'student')->get('/student/certificates/' . $certificate->id)->assertOk()->assertSee('ID / passport no. FN123456');

        // A student registered before the number was collected has no ID line.
        $student->update(['id_number' => null]);
        $this->actingAs($student->fresh(), 'student')->get('/student/certificates/' . $certificate->id)->assertOk()->assertDontSee('ID / passport no.');
    }

    public function test_in_order_course_keeps_later_lessons_and_assessments_closed(): void
    {
        $this->course->update(['is_sequential' => true]);
        $module = $this->course->modules()->create(['title' => 'Module 1', 'position' => 1]);
        $one = $module->lessons()->create(['title' => 'Lesson one', 'position' => 1]);
        $two = $module->lessons()->create(['title' => 'Lesson two', 'position' => 2]);
        $quiz = $module->quizzes()->create(['course_id' => $this->course->id, 'title' => 'Module quiz', 'pass_mark' => 50, 'is_published' => true]);
        $question = $quiz->questions()->create(['text' => 'Pick']);
        $question->options()->createMany([['text' => 'Right', 'is_correct' => true], ['text' => 'Wrong', 'is_correct' => false]]);
        $final = $this->course->assignments()->create(['title' => 'Final report', 'is_published' => true]);
        $student = $this->student();

        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertSee('worked through in order')->assertSee('fa-lock', false);
        $this->actingAs($student, 'student')->get('/student/lessons/' . $one->id)->assertOk()->assertSee('Course outline')->assertSee('0 of 2 lessons completed');
        $this->actingAs($student, 'student')->get('/student/lessons/' . $two->id)->assertRedirect('/student/courses/internal-auditor');
        $this->actingAs($student, 'student')->post('/student/lessons/' . $two->id . '/complete')->assertStatus(403);
        $this->actingAs($student, 'student')->get('/student/quizzes/' . $quiz->id)->assertStatus(403);
        $this->actingAs($student, 'student')->get('/student/assignments/' . $final->id)->assertStatus(403);

        $this->actingAs($student, 'student')->post('/student/lessons/' . $one->id . '/complete')->assertRedirect('/student/lessons/' . $two->id);
        $this->actingAs($student, 'student')->get('/student/lessons/' . $two->id)->assertOk()->assertSee('1 of 2 lessons completed');
        $this->actingAs($student, 'student')->get('/student/quizzes/' . $quiz->id)->assertStatus(403);
        $this->actingAs($student, 'student')->post('/student/lessons/' . $two->id . '/complete');
        $this->actingAs($student, 'student')->get('/student/quizzes/' . $quiz->id)->assertOk();
        $this->actingAs($student, 'student')->get('/student/assignments/' . $final->id)->assertOk();
    }

    public function test_course_not_set_in_order_leaves_everything_open(): void
    {
        $module = $this->course->modules()->create(['title' => 'Module 1']);
        $module->lessons()->create(['title' => 'Lesson one', 'position' => 1]);
        $two = $module->lessons()->create(['title' => 'Lesson two', 'position' => 2]);

        $this->actingAs($this->student(), 'student')->get('/student/lessons/' . $two->id)->assertOk()->assertDontSee('fa-lock', false);
    }
}
