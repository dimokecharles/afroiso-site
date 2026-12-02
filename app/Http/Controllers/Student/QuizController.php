<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Support\Completion;
use Illuminate\Http\Request;

/** Taking a quiz in the student portal. Quizzes are marked straight away. */
class QuizController extends Controller
{
    public function show(Request $request, Quiz $quiz)
    {
        $student = $this->authorise($request, $quiz);
        $standing = $quiz->standingFor($student);
        $startedAt = $quiz->time_limit ? $quiz->startedAt($student) : null;

        // The time ran out while the student was away: the attempt is used and marked with no answers.
        if ($startedAt && $this->secondsLeft($quiz, $startedAt) <= -Quiz::GRACE_SECONDS) {
            $attempt = $this->mark($quiz, $student, [], true);

            return redirect()->route('student.quiz.result', $attempt)->with('status', 'The time for this quiz ran out before your answers were sent.');
        }

        return view('student.quiz', [
            'quiz' => $quiz->load('questions.options'),
            'course' => $quiz->course,
            'standing' => $standing,
            'attempts' => $quiz->attempts()->where('student_id', $student->id)->latest()->get(),
            // A timed quiz shows its questions only once the student has pressed Start.
            'started' => ! $quiz->time_limit || $startedAt !== null,
            'secondsLeft' => $startedAt ? max(0, $this->secondsLeft($quiz, $startedAt)) : null,
        ]);
    }

    /** Start the clock on a timed quiz. */
    public function start(Request $request, Quiz $quiz)
    {
        $student = $this->authorise($request, $quiz);
        abort_unless($quiz->standingFor($student)['canTry'], 403, 'You have no attempts left for this quiz.');

        if ($quiz->time_limit) {
            $quiz->start($student);
        }

        return redirect()->route('student.quiz', $quiz);
    }

    public function submit(Request $request, Quiz $quiz)
    {
        $student = $this->authorise($request, $quiz);
        abort_unless($quiz->standingFor($student)['canTry'], 403, 'You have no attempts left for this quiz.');

        $late = false;
        if ($quiz->time_limit) {
            $startedAt = $quiz->startedAt($student);
            abort_unless($startedAt !== null, 409, 'Start the quiz before sending answers.');
            $late = $this->secondsLeft($quiz, $startedAt) <= -Quiz::GRACE_SECONDS;
        }

        // Answers that arrive after the time limit (plus a short allowance) are not counted.
        $attempt = $this->mark($quiz, $student, $late ? [] : (array) $request->input('answers', []), $late);

        return redirect()->route('student.quiz.result', $attempt)->with('status', $late ? 'Your answers arrived after the time limit, so they could not be counted.' : null);
    }

    public function result(Request $request, QuizAttempt $attempt)
    {
        $student = $this->authorise($request, $attempt->quiz);
        abort_unless($attempt->student_id === $student->id, 403);

        return view('student.quiz-result', [
            'attempt' => $attempt,
            'quiz' => $attempt->quiz->load('questions.options'),
            'course' => $attempt->quiz->course,
            'standing' => $attempt->quiz->standingFor($student),
        ]);
    }

    /** Mark the answers, store the attempt and stop the clock. */
    private function mark(Quiz $quiz, Student $student, array $given, bool $timedOut): QuizAttempt
    {
        $answers = [];
        $score = 0;
        $questions = $quiz->questions()->with('options')->get();

        foreach ($questions as $question) {
            $answer = $given[$question->id] ?? null;

            if ($question->type === 'blank') {
                $answer = is_string($answer) && trim($answer) !== '' ? mb_substr(trim(preg_replace('/\s+/', ' ', $answer)), 0, 500) : null;
            } else {
                // Only an option that belongs to the question counts as an answer.
                $answer = $question->options->firstWhere('id', (int) $answer)?->id;
            }

            $answers[$question->id] = $answer;
            $score += $question->isCorrect($answer) ? $question->marks : 0;
        }

        $total = (int) $questions->sum('marks');
        $percent = $total > 0 ? (int) round($score / $total * 100) : 0;
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id, 'student_id' => $student->id, 'score' => $score, 'total' => $total,
            'percent' => $percent, 'passed' => $percent >= $quiz->pass_mark, 'answers' => $answers, 'timed_out' => $timedOut,
        ]);
        $quiz->clearStart($student);

        if ($attempt->passed) {
            Completion::check($student, $quiz->course);
        }

        return $attempt;
    }

    private function secondsLeft(Quiz $quiz, \Illuminate\Support\Carbon $startedAt): int
    {
        // Rounded up, because the start time is stored to the whole second.
        return (int) ceil(now()->diffInSeconds($startedAt->copy()->addMinutes($quiz->time_limit), false));
    }

    private function authorise(Request $request, Quiz $quiz): Student
    {
        $student = $request->user('student');
        abort_unless($student->isEnrolledOn($quiz->course), 403, 'You are not enrolled on this course.');
        abort_unless($quiz->is_published, 404);
        abort_if(\App\Support\CourseAccess::assessmentLocked($student, $quiz), 403, 'This opens when you have completed the lessons before it.');

        return $student;
    }
}
