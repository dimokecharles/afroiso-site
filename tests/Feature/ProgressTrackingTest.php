<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Course;
use App\Models\LessonProgress;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressTrackingTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private array $lessons;

    protected function setUp(): void
    {
        parent::setUp();
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
        $first = $this->course->modules()->create(['title' => 'Module 1', 'position' => 10]);
        $second = $this->course->modules()->create(['title' => 'Module 2', 'position' => 20]);
        $this->lessons = [
            $first->lessons()->create(['title' => 'Lesson one', 'position' => 10]),
            $first->lessons()->create(['title' => 'Lesson two', 'position' => 20]),
            $second->lessons()->create(['title' => 'Lesson three', 'position' => 10]),
            $second->lessons()->create(['title' => 'Draft lesson', 'position' => 20, 'is_published' => false]),
        ];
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

    public function test_student_completes_lessons_and_sees_progress(): void
    {
        $student = $this->student('tendai@example.com', $this->course);
        [$one, $two, $three, $draft] = $this->lessons;

        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertSee('0% complete')->assertSee('Start the course');
        $this->actingAs($student, 'student')->get('/student/lessons/' . $one->id)->assertOk()->assertSee('Mark as complete and continue');

        $this->actingAs($student, 'student')->post('/student/lessons/' . $one->id . '/complete')->assertRedirect('/student/lessons/' . $two->id);
        // Completing twice does not count twice.
        $this->actingAs($student, 'student')->post('/student/lessons/' . $one->id . '/complete');
        $this->assertSame(1, LessonProgress::count());
        $this->assertSame(['done' => 1, 'total' => 3, 'percent' => 33], $student->progressFor($this->course));

        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertSee('33% complete')->assertSee('1 of 3 lessons done')->assertSee('Continue where I left off')->assertSee('/student/lessons/' . $two->id, false);
        $this->actingAs($student, 'student')->get('/student')->assertOk()->assertSee('33% complete')->assertSee('Continue course');
        $this->actingAs($student, 'student')->get('/student/lessons/' . $one->id)->assertOk()->assertSee('You have completed this lesson.');

        $this->actingAs($student, 'student')->post('/student/lessons/' . $one->id . '/complete', ['undo' => 1])->assertRedirect('/student/lessons/' . $one->id);
        $this->assertSame(0, LessonProgress::count());

        // The last lesson first: the course is not finished while earlier lessons are open.
        $this->actingAs($student, 'student')->post('/student/lessons/' . $three->id . '/complete')->assertRedirect('/student/courses/internal-auditor');
        $this->actingAs($student, 'student')->post('/student/lessons/' . $one->id . '/complete');
        $this->actingAs($student, 'student')->post('/student/lessons/' . $two->id . '/complete');
        $this->assertSame(100, $student->progressFor($this->course)['percent']);
        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertSee('100% complete')->assertSee('You have completed every lesson.');

        $this->actingAs($student, 'student')->post('/student/lessons/' . $draft->id . '/complete')->assertNotFound();
    }

    public function test_only_enrolled_students_can_mark_lessons(): void
    {
        $this->post('/student/lessons/' . $this->lessons[0]->id . '/complete')->assertRedirect('/student/login');
        $this->actingAs($this->student('other@example.com'), 'student')->post('/student/lessons/' . $this->lessons[0]->id . '/complete')->assertStatus(403);
        $this->assertSame(0, LessonProgress::count());
    }

    public function test_staff_see_each_students_progress(): void
    {
        $ahead = $this->student('ahead@example.com', $this->course, 'Ahead Student');
        $this->student('behind@example.com', $this->course, 'Behind Student');
        foreach (array_slice($this->lessons, 0, 3) as $lesson) {
            LessonProgress::create(['student_id' => $ahead->id, 'lesson_id' => $lesson->id, 'completed_at' => now()]);
        }

        $this->actingAs(User::factory()->create(['role' => 'sales']))->get('/admin/courses/internal-auditor/progress')
            ->assertOk()
            ->assertSeeInOrder(['Ahead Student', '100%', '3 of 3', 'Behind Student', '0%', '0 of 3', 'Not started'])
            ->assertSee('50%');
        $this->actingAs(User::factory()->create())->get('/admin/enrolments')->assertOk()->assertSee('Student progress');
        $this->actingAs(User::factory()->create(['role' => 'content']))->get('/admin/courses/internal-auditor/progress')->assertStatus(403);
    }
}
