<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;

/** Taking a quiz in the student portal. Quizzes are marked straight away. */
class QuizController extends Controller
{
    public function show(Request $request, Quiz $quiz)
    {
        $student = $this->authorise($request, $quiz);
        $standing = $quiz->standingFor($student);

        return view('student.quiz', [
            'quiz' => $quiz->load('questions.options'),
            'course' => $quiz->course,
            'standing' => $standing,
            'attempts' => $quiz->attempts()->where('student_id', $student->id)->latest()->get(),
        ]);
    }

    public function submit(Request $request, Quiz $quiz)
    {
        $student = $this->authorise($request, $quiz);
        abort_unless($quiz->standingFor($student)['canTry'], 403, 'You have no attempts left for this quiz.');

        $given = (array) $request->input('answers', []);
        $answers = [];
        $score = 0;
        $questions = $quiz->questions()->with('options')->get();

        foreach ($questions as $question) {
            // Only an option that belongs to the question counts as an answer.
            $option = $question->options->firstWhere('id', (int) ($given[$question->id] ?? 0));
            $answers[$question->id] = $option?->id;
            $score += $option?->is_correct ? 1 : 0;
        }

        $total = $questions->count();
        $percent = $total > 0 ? (int) round($score / $total * 100) : 0;
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id, 'student_id' => $student->id, 'score' => $score, 'total' => $total,
            'percent' => $percent, 'passed' => $percent >= $quiz->pass_mark, 'answers' => $answers,
        ]);

        if ($attempt->passed) {
            \App\Support\Completion::check($student, $quiz->course);
        }

        return redirect()->route('student.quiz.result', $attempt);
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

    private function authorise(Request $request, Quiz $quiz)
    {
        $student = $request->user('student');
        abort_unless($student->isEnrolledOn($quiz->course), 403, 'You are not enrolled on this course.');
        abort_unless($quiz->is_published, 404);

        return $student;
    }
}
