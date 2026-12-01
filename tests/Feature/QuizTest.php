<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
    }

    private function student(string $email = 'tendai@example.com', bool $enrolled = true): Student
    {
        $student = Student::create(['name' => 'Tendai Ncube', 'email' => $email, 'password' => 'correct-horse-9']);
        $student->activate();
        if ($enrolled) {
            Application::create(['student_id' => $student->id, 'course_id' => $this->course->id, 'status' => 'enrolled']);
        }

        return $student;
    }

    /** A published quiz with the given number of questions. Each has a right answer ("Right") and a wrong one. */
    private function quiz(int $questions = 4, array $extra = []): Quiz
    {
        $quiz = $this->course->quizzes()->create($extra + ['title' => 'Module 1 quiz', 'pass_mark' => 75, 'is_published' => true]);
        for ($i = 1; $i <= $questions; $i++) {
            $question = $quiz->questions()->create(['text' => 'Question ' . $i, 'explanation' => 'Because of clause ' . $i, 'position' => $i]);
            $question->options()->createMany([['text' => 'Right ' . $i, 'is_correct' => true, 'position' => 1], ['text' => 'Wrong ' . $i, 'is_correct' => false, 'position' => 2]]);
        }

        return $quiz;
    }

    /** Answers with the first $right questions correct and the rest wrong. */
    private function answers(Quiz $quiz, int $right): array
    {
        $answers = [];
        foreach ($quiz->questions()->with('options')->get() as $index => $question) {
            $answers[$question->id] = $question->options->firstWhere('is_correct', $index < $right)->id;
        }

        return ['answers' => $answers];
    }

    public function test_staff_build_a_quiz_with_questions(): void
    {
        $editor = User::factory()->create(['role' => 'content']);
        $module = $this->course->modules()->create(['title' => 'Module 1']);

        $this->actingAs($editor)->get('/admin/courses/internal-auditor/quizzes/create?module=' . $module->id)->assertOk()->assertSee('After Module 1');
        $this->actingAs($editor)->post('/admin/courses/internal-auditor/quizzes', ['title' => 'Module 1 quiz', 'module_id' => $module->id, 'pass_mark' => 80, 'max_attempts' => 3])->assertRedirect();
        $quiz = Quiz::first();
        $this->assertFalse($quiz->is_published);
        $this->assertSame(3, $quiz->max_attempts);

        // It cannot be shown to students while it has no questions.
        $this->actingAs($editor)->put('/admin/quizzes/' . $quiz->id, ['title' => 'Module 1 quiz', 'pass_mark' => 80, 'is_published' => 1])->assertSessionHasErrors();
        $this->assertFalse($quiz->fresh()->is_published);

        $this->actingAs($editor)->post('/admin/quizzes/' . $quiz->id . '/questions', ['text' => 'One answer only', 'options' => ['Only'], 'correct' => 0])->assertSessionHasErrors('options');
        $this->actingAs($editor)->post('/admin/quizzes/' . $quiz->id . '/questions', ['text' => 'Empty correct', 'options' => ['A', 'B', ''], 'correct' => 2])->assertSessionHasErrors('correct');
        $this->actingAs($editor)->post('/admin/quizzes/' . $quiz->id . '/questions', ['text' => 'No correct', 'options' => ['A', 'B']])->assertSessionHasErrors('correct');
        $this->assertSame(0, Question::count());

        $this->actingAs($editor)->post('/admin/quizzes/' . $quiz->id . '/questions', [
            'text' => 'What does an audit provide?', 'options' => ['Evidence', '', 'Opinion', 'Guesswork'], 'correct' => 0, 'explanation' => 'Audits collect evidence.',
        ])->assertRedirect();
        $question = Question::first();
        $this->assertSame(['Evidence', 'Opinion', 'Guesswork'], $question->options->pluck('text')->all());
        $this->assertSame('Evidence', $question->options->firstWhere('is_correct', true)->text);

        $this->actingAs($editor)->get('/admin/quizzes/' . $quiz->id . '/edit')->assertOk()->assertSee('What does an audit provide?')->assertSee('Questions (1)');
        $this->actingAs($editor)->get('/admin/questions/' . $question->id . '/edit')->assertOk()->assertSee('Guesswork');
        $this->actingAs($editor)->put('/admin/questions/' . $question->id, ['text' => 'What does an audit provide?', 'options' => ['Evidence', 'Opinion'], 'correct' => 1])->assertRedirect();
        $this->assertSame('Opinion', $question->fresh()->options->firstWhere('is_correct', true)->text);

        $this->actingAs($editor)->put('/admin/quizzes/' . $quiz->id, ['title' => 'Module 1 quiz', 'module_id' => $module->id, 'pass_mark' => 80, 'is_published' => 1])->assertRedirect();
        $this->assertTrue($quiz->fresh()->is_published);
        $this->actingAs($editor)->get('/admin/courses/internal-auditor/content')->assertOk()->assertSee('Quiz: Module 1 quiz');

        // Deleting the last question hides the quiz again.
        $this->actingAs($editor)->delete('/admin/questions/' . $question->id)->assertRedirect();
        $this->assertFalse($quiz->fresh()->is_published);
        $this->actingAs(User::factory()->create(['role' => 'sales']))->get('/admin/quizzes/' . $quiz->id . '/edit')->assertStatus(403);
    }

    public function test_student_fails_then_passes_and_sees_the_right_feedback(): void
    {
        $quiz = $this->quiz();
        $student = $this->student();

        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertSee('Quiz: Module 1 quiz')->assertSee('Pass mark 75%');
        $this->actingAs($student, 'student')->get('/student/quizzes/' . $quiz->id)->assertOk()->assertSee('Question 1')->assertSee('Right 1')->assertSee('Send my answers');

        // Two of four correct: 50%, below the 75% pass mark.
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, 2))->assertRedirect();
        $first = QuizAttempt::first();
        $this->assertSame([2, 4, 50, false], [$first->score, $first->total, $first->percent, $first->passed]);
        $this->actingAs($student, 'student')->get('/student/quiz-results/' . $first->id)
            ->assertOk()->assertSee('Not passed this time')->assertSee('50%')->assertSee('Try again')
            ->assertDontSee('Correct answer:')->assertDontSee('Because of clause');

        // Three of four: 75%, which meets the pass mark.
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, 3))->assertRedirect();
        $second = QuizAttempt::latest('id')->first();
        $this->assertTrue($second->passed);
        $this->actingAs($student, 'student')->get('/student/quiz-results/' . $second->id)
            ->assertOk()->assertSee('You passed')->assertSee('Correct answer: Right 4')->assertSee('Because of clause 1');
        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertSee('Passed, 75%');

        // A passed quiz cannot be taken again.
        $this->actingAs($student, 'student')->get('/student/quizzes/' . $quiz->id)->assertOk()->assertSee('You passed this quiz with 75%')->assertDontSee('Send my answers');
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, 4))->assertStatus(403);
        $this->assertSame(2, QuizAttempt::count());
    }

    public function test_missing_and_foreign_answers_count_as_wrong(): void
    {
        $quiz = $this->quiz(2);
        $other = $this->quiz(1);
        $student = $this->student();
        $questions = $quiz->questions()->with('options')->get();
        $foreignRight = $other->questions()->first()->options->firstWhere('is_correct', true)->id;

        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, ['answers' => [$questions[0]->id => $foreignRight]])->assertRedirect();

        $attempt = QuizAttempt::first();
        $this->assertSame(0, $attempt->score);
        $this->assertSame([$questions[0]->id => null, $questions[1]->id => null], $attempt->answers);
    }

    public function test_attempt_limit_is_enforced(): void
    {
        $quiz = $this->quiz(2, ['max_attempts' => 2]);
        $student = $this->student();

        $this->actingAs($student, 'student')->get('/student/quizzes/' . $quiz->id)->assertOk()->assertSee('You have 2 attempts left');
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, 0));
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, 0));
        $this->actingAs($student, 'student')->get('/student/quizzes/' . $quiz->id)->assertOk()->assertSee('No attempts left')->assertDontSee('Send my answers');
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, 2))->assertStatus(403);
        $this->assertSame(2, QuizAttempt::count());
    }

    public function test_quizzes_and_results_are_closed_to_other_people(): void
    {
        $quiz = $this->quiz(2);
        $hidden = $this->quiz(1, ['title' => 'Hidden quiz', 'is_published' => false]);
        $student = $this->student();
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, 2));
        $attempt = QuizAttempt::first();
        auth('student')->logout();

        $this->get('/student/quizzes/' . $quiz->id)->assertRedirect('/student/login');
        $this->actingAs($this->student('outsider@example.com', false), 'student')->get('/student/quizzes/' . $quiz->id)->assertStatus(403);
        $this->actingAs($this->student('classmate@example.com'), 'student')->get('/student/quiz-results/' . $attempt->id)->assertStatus(403);
        $this->actingAs($student, 'student')->get('/student/quizzes/' . $hidden->id)->assertNotFound();
        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')->assertOk()->assertDontSee('Hidden quiz');
    }

    public function test_staff_see_quiz_results(): void
    {
        $quiz = $this->quiz(2);
        $student = $this->student();
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, 1));
        $this->actingAs($student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, 2));
        $sales = User::factory()->create(['role' => 'sales']);

        $this->actingAs($sales, 'web')->get('/admin/quizzes/' . $quiz->id . '/results')
            ->assertOk()->assertSee('Tendai Ncube')->assertSee('100%')->assertSee('Passed')->assertSeeInOrder(['Attempts', '2']);
        $this->actingAs($sales, 'web')->get('/admin/courses/internal-auditor/progress')->assertOk()->assertSee('Quiz results')->assertSee('Module 1 quiz');
        $this->actingAs(User::factory()->create(['role' => 'content']), 'web')->get('/admin/quizzes/' . $quiz->id . '/results')->assertStatus(403);
    }
}
