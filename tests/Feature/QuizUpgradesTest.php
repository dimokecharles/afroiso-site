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

class QuizUpgradesTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
        $this->student = Student::create(['name' => 'Tendai Ncube', 'email' => 'tendai@example.com', 'password' => 'correct-horse-9']);
        $this->student->activate();
        Application::create(['student_id' => $this->student->id, 'course_id' => $this->course->id, 'status' => 'enrolled']);
    }

    /** A quiz with one question of each type: choice (2 marks), true or false (1 mark) and blank (3 marks). */
    private function quiz(array $extra = []): Quiz
    {
        $quiz = $this->course->quizzes()->create($extra + ['title' => 'Mixed quiz', 'pass_mark' => 50, 'is_published' => true]);
        $choice = $quiz->questions()->create(['type' => 'choice', 'text' => 'Pick one', 'marks' => 2, 'position' => 1]);
        $choice->options()->createMany([['text' => 'Right', 'is_correct' => true], ['text' => 'Wrong', 'is_correct' => false]]);
        $truth = $quiz->questions()->create(['type' => 'truefalse', 'text' => 'Audits need evidence', 'marks' => 1, 'position' => 2]);
        $truth->options()->createMany([['text' => 'True', 'is_correct' => true], ['text' => 'False', 'is_correct' => false]]);
        $quiz->questions()->create(['type' => 'blank', 'text' => 'The QMS standard is ISO ____', 'marks' => 3, 'accepted' => '9001|ISO 9001', 'position' => 3]);

        return $quiz;
    }

    private function answers(Quiz $quiz, bool $choice, bool $truth, ?string $blank): array
    {
        [$first, $second, $third] = $quiz->questions()->with('options')->get()->all();

        return ['answers' => [
            $first->id => $first->options->firstWhere('is_correct', $choice)->id,
            $second->id => $second->options->firstWhere('is_correct', $truth)->id,
            $third->id => $blank,
        ]];
    }

    public function test_staff_add_true_false_and_blank_questions_with_marks(): void
    {
        $editor = User::factory()->create(['role' => 'content']);
        $quiz = $this->course->quizzes()->create(['title' => 'Quiz', 'pass_mark' => 50]);

        $this->actingAs($editor, 'web')->put('/admin/quizzes/' . $quiz->id, ['title' => 'Quiz', 'pass_mark' => 50, 'time_limit' => 30])->assertRedirect();
        $this->assertSame(30, $quiz->fresh()->time_limit);

        $this->actingAs($editor, 'web')->post('/admin/quizzes/' . $quiz->id . '/questions', ['type' => 'truefalse', 'text' => 'Audits need evidence', 'marks' => 2])->assertSessionHasErrors('truth');
        $this->actingAs($editor, 'web')->post('/admin/quizzes/' . $quiz->id . '/questions', ['type' => 'truefalse', 'text' => 'Audits need evidence', 'marks' => 2, 'truth' => 'true'])->assertRedirect();
        $truth = Question::first();
        $this->assertSame(['truefalse', 2, ['True', 'False'], 'True'], [$truth->type, $truth->marks, $truth->options->pluck('text')->all(), $truth->correctAnswerText()]);

        $this->actingAs($editor, 'web')->post('/admin/quizzes/' . $quiz->id . '/questions', ['type' => 'blank', 'text' => 'ISO ____', 'marks' => 3, 'accepted' => ' | '])->assertSessionHasErrors('accepted');
        $this->actingAs($editor, 'web')->post('/admin/quizzes/' . $quiz->id . '/questions', ['type' => 'blank', 'text' => 'ISO ____', 'marks' => 3, 'accepted' => ' 9001 | ISO 9001 '])->assertRedirect();
        $blank = Question::latest('id')->first();
        $this->assertSame(['9001', 'ISO 9001'], $blank->acceptedAnswers());
        $this->assertSame(0, $blank->options()->count());

        $this->actingAs($editor, 'web')->get('/admin/quizzes/' . $quiz->id . '/edit')->assertOk()->assertSee('5 marks in total')->assertSee('Accepted: 9001 or ISO 9001')->assertSee('True or false');
        $this->actingAs($editor, 'web')->get('/admin/questions/' . $blank->id . '/edit')->assertOk()->assertSee('9001|ISO 9001');
        // A question can change type.
        $this->actingAs($editor, 'web')->put('/admin/questions/' . $blank->id, ['type' => 'choice', 'text' => 'Pick', 'marks' => 1, 'options' => ['A', 'B'], 'correct' => 1])->assertRedirect();
        $this->assertSame(['choice', null, 'B'], [$blank->fresh()->type, $blank->fresh()->accepted, $blank->fresh()->correctAnswerText()]);
    }

    public function test_marks_are_weighted_and_blank_answers_are_matched_loosely(): void
    {
        $quiz = $this->quiz();

        $this->actingAs($this->student, 'student')->get('/student/quizzes/' . $quiz->id)->assertOk()->assertSee('6 marks')->assertSee('Your answer')->assertSee('Audits need evidence');
        // Wrong choice (0 of 2), right true/false (1), right blank typed loosely (3): 4 of 6 = 67%.
        $this->actingAs($this->student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, false, true, '  iso   9001. '))->assertRedirect();

        $attempt = QuizAttempt::first();
        $this->assertSame([4, 6, 67, true], [$attempt->score, $attempt->total, $attempt->percent, $attempt->passed]);
        $this->actingAs($this->student, 'student')->get('/student/quiz-results/' . $attempt->id)
            ->assertOk()->assertSee('4 of 6 marks')->assertSee('Your answer: iso 9001.')->assertSee('Correct answer: Right');

        $staff = User::factory()->create(['role' => 'sales']);
        $this->actingAs($staff, 'web')->get('/admin/quizzes/' . $quiz->id . '/results')->assertOk()->assertSee('Best answers');
        $this->actingAs($staff, 'web')->get('/admin/quiz-attempts/' . $attempt->id)->assertOk()->assertSee('Tendai Ncube')->assertSee('4 of 6 marks')->assertSee("Student's answer: iso 9001.", false)->assertSee('Correct answer: Right');
        $this->actingAs(User::factory()->create(['role' => 'content']), 'web')->get('/admin/quiz-attempts/' . $attempt->id)->assertStatus(403);
    }

    public function test_a_wrong_blank_scores_nothing(): void
    {
        $quiz = $this->quiz();
        $this->actingAs($this->student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, true, true, '14001'));

        $this->assertSame([3, 6, 50], [QuizAttempt::first()->score, QuizAttempt::first()->total, QuizAttempt::first()->percent]);
    }

    public function test_timed_quiz_starts_a_clock_and_accepts_answers_in_time(): void
    {
        $this->freezeTime();
        $quiz = $this->quiz(['time_limit' => 10]);

        $this->actingAs($this->student, 'student')->get('/student/quizzes/' . $quiz->id)->assertOk()->assertSee('This quiz is timed')->assertSee('Start the quiz')->assertDontSee('Send my answers');
        // Answers cannot be sent before the clock is started.
        $this->actingAs($this->student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, true, true, '9001'))->assertStatus(409);

        $this->actingAs($this->student, 'student')->post('/student/quizzes/' . $quiz->id . '/start')->assertRedirect('/student/quizzes/' . $quiz->id);
        $this->travel(4)->minutes();
        // Pressing Start again, or reloading, does not reset the clock.
        $this->actingAs($this->student, 'student')->post('/student/quizzes/' . $quiz->id . '/start');
        $this->actingAs($this->student, 'student')->get('/student/quizzes/' . $quiz->id)->assertOk()->assertSee('Time left')->assertSee('data-seconds="360"', false)->assertSee('Send my answers');

        $this->travel(5)->minutes();
        $this->actingAs($this->student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, true, true, '9001'))->assertRedirect();
        $attempt = QuizAttempt::first();
        $this->assertSame([6, false], [$attempt->score, $attempt->timed_out]);
        $this->assertNull($quiz->startedAt($this->student));
    }

    public function test_answers_after_the_time_limit_are_not_counted(): void
    {
        $quiz = $this->quiz(['time_limit' => 10, 'max_attempts' => 2]);

        $this->actingAs($this->student, 'student')->post('/student/quizzes/' . $quiz->id . '/start');
        $this->travel(12)->minutes();
        $this->actingAs($this->student, 'student')->post('/student/quizzes/' . $quiz->id, $this->answers($quiz, true, true, '9001'))->assertRedirect()->assertSessionHas('status');
        $late = QuizAttempt::first();
        $this->assertSame([0, true, false], [$late->score, $late->timed_out, $late->passed]);

        // Leaving a started quiz until the time is gone also uses the attempt.
        $this->actingAs($this->student, 'student')->post('/student/quizzes/' . $quiz->id . '/start');
        $this->travel(30)->minutes();
        $this->actingAs($this->student, 'student')->get('/student/quizzes/' . $quiz->id)->assertRedirect();
        $this->assertSame(2, QuizAttempt::count());
        $this->actingAs($this->student, 'student')->get('/student/quizzes/' . $quiz->id)->assertOk()->assertSee('No attempts left');
        $this->actingAs($this->student, 'student')->post('/student/quizzes/' . $quiz->id . '/start')->assertStatus(403);
    }
}
