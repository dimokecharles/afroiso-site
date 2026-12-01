<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Quizzes for a course: the quiz settings, its questions, and students' results. */
class QuizController extends Controller
{
    public function create(Course $course)
    {
        return view('admin.quizzes.form', ['course' => $course, 'quiz' => new Quiz(['pass_mark' => 70, 'module_id' => request()->integer('module') ?: null])]);
    }

    public function store(Request $request, Course $course)
    {
        $quiz = $course->quizzes()->create($this->quizData($request, $course));

        return redirect()->route('admin.quizzes.edit', $quiz)->with('status', 'Quiz created. Add its questions below, then switch it on for students.');
    }

    public function edit(Quiz $quiz)
    {
        return view('admin.quizzes.form', ['course' => $quiz->course, 'quiz' => $quiz->load('questions.options')]);
    }

    public function update(Request $request, Quiz $quiz)
    {
        $data = $this->quizData($request, $quiz->course);

        if ($data['is_published'] && $quiz->questions()->count() === 0) {
            return back()->withInput()->withErrors('Add at least one question before showing this quiz to students.');
        }

        $quiz->update($data);

        return redirect()->route('admin.quizzes.edit', $quiz)->with('status', 'Quiz saved.');
    }

    public function destroy(Quiz $quiz)
    {
        $course = $quiz->course;
        $quiz->delete();

        return redirect()->route('admin.content.index', $course)->with('status', 'Quiz deleted, with its questions and results.');
    }

    public function storeQuestion(Request $request, Quiz $quiz)
    {
        [$question, $options] = $this->questionData($request);
        $created = $quiz->questions()->create($question + ['position' => (int) $quiz->questions()->max('position') + 10]);
        $created->options()->createMany($options);

        return redirect()->to(route('admin.quizzes.edit', $quiz) . '#add-question')->with('status', 'Question added.');
    }

    public function editQuestion(Question $question)
    {
        return view('admin.quizzes.question', ['question' => $question->load('options'), 'quiz' => $question->quiz]);
    }

    public function updateQuestion(Request $request, Question $question)
    {
        [$data, $options] = $this->questionData($request);
        $question->update($data + ['position' => $request->integer('position', $question->position)]);
        $question->options()->delete();
        $question->options()->createMany($options);

        return redirect()->route('admin.quizzes.edit', $question->quiz)->with('status', 'Question saved.');
    }

    public function destroyQuestion(Question $question)
    {
        $quiz = $question->quiz;
        $question->delete();

        // A quiz with no questions cannot be taken, so it is hidden again.
        if ($quiz->questions()->count() === 0) {
            $quiz->update(['is_published' => false]);
        }

        return redirect()->route('admin.quizzes.edit', $quiz)->with('status', 'Question deleted.');
    }

    /** Every student's results for this quiz. */
    public function results(Quiz $quiz)
    {
        $rows = $quiz->attempts()->with('student')->latest()->get()->groupBy('student_id')->map(fn ($attempts) => [
            'student' => $attempts->first()->student,
            'attempts' => $attempts->count(),
            'best' => $attempts->max('percent'),
            'passed' => $attempts->contains('passed', true),
            'last' => $attempts->first()->created_at,
        ])->sortBy(fn ($row) => $row['student']?->name)->values();

        return view('admin.quizzes.results', ['quiz' => $quiz, 'rows' => $rows]);
    }

    private function quizData(Request $request, Course $course): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'module_id' => ['nullable', Rule::exists('modules', 'id')->where('course_id', $course->id)],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'pass_mark' => ['required', 'integer', 'min:1', 'max:100'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return $data + ['is_published' => $request->boolean('is_published')];
    }

    /** A question needs its text, at least two answers, and one of them marked as correct. */
    private function questionData(Request $request): array
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:3000'],
            'explanation' => ['nullable', 'string', 'max:3000'],
            'options' => ['required', 'array', 'max:6'],
            'options.*' => ['nullable', 'string', 'max:1000'],
            'correct' => ['required', 'integer', 'min:0', 'max:5'],
        ], ['correct.required' => 'Choose which answer is the correct one.']);

        $options = [];
        foreach ($data['options'] as $index => $text) {
            if (trim((string) $text) !== '') {
                $options[] = ['text' => trim($text), 'is_correct' => (int) $index === (int) $data['correct'], 'position' => count($options) + 1];
            }
        }

        abort_if(count($options) < 2, back()->withInput()->withErrors(['options' => 'Give at least two answers.']));
        abort_if(collect($options)->where('is_correct', true)->isEmpty(), back()->withInput()->withErrors(['correct' => 'The answer marked as correct is empty. Choose a filled-in answer.']));

        return [['text' => $data['text'], 'explanation' => $data['explanation'] ?? null], $options];
    }
}
