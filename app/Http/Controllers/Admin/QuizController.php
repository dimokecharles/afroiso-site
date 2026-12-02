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
            'latest' => $attempts->first(),
            'bestAttempt' => $attempts->sortByDesc('percent')->first(),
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
            'time_limit' => ['nullable', 'integer', 'min:1', 'max:600'],
        ]);

        return $data + ['is_published' => $request->boolean('is_published')];
    }

    /**
     * A question needs its text, its marks and its answers:
     *  - multiple choice: at least two answers, one of them marked as correct;
     *  - true or false: which of the two is correct;
     *  - fill in the blank: at least one accepted answer.
     */
    private function questionData(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', 'in:' . implode(',', array_keys(Question::TYPES))],
            'text' => ['required', 'string', 'max:3000'],
            'marks' => ['nullable', 'integer', 'min:1', 'max:100'],
            'explanation' => ['nullable', 'string', 'max:3000'],
            'options' => ['nullable', 'array', 'max:6'],
            'options.*' => ['nullable', 'string', 'max:1000'],
            'correct' => ['nullable', 'integer', 'min:0', 'max:5'],
            'truth' => ['nullable', 'in:true,false'],
            'accepted' => ['nullable', 'string', 'max:1000'],
        ]);

        $fail = fn (string $field, string $message) => abort(back()->withInput()->withErrors([$field => $message]));
        $data['type'] = $data['type'] ?? 'choice';
        $question = ['type' => $data['type'], 'text' => $data['text'], 'marks' => (int) ($data['marks'] ?? 1), 'explanation' => $data['explanation'] ?? null, 'accepted' => null];
        $options = [];

        if ($data['type'] === 'truefalse') {
            if (! isset($data['truth'])) {
                $fail('truth', 'Choose whether the statement is true or false.');
            }
            $options = [
                ['text' => 'True', 'is_correct' => $data['truth'] === 'true', 'position' => 1],
                ['text' => 'False', 'is_correct' => $data['truth'] === 'false', 'position' => 2],
            ];
        } elseif ($data['type'] === 'blank') {
            $accepted = array_values(array_filter(array_map('trim', explode('|', (string) ($data['accepted'] ?? ''))), fn ($answer) => $answer !== ''));
            if ($accepted === []) {
                $fail('accepted', 'Give at least one accepted answer.');
            }
            $question['accepted'] = implode('|', $accepted);
        } else {
            foreach ($data['options'] ?? [] as $index => $text) {
                if (trim((string) $text) !== '') {
                    $options[] = ['text' => trim($text), 'is_correct' => isset($data['correct']) && (int) $index === (int) $data['correct'], 'position' => count($options) + 1];
                }
            }
            if (count($options) < 2) {
                $fail('options', 'Give at least two answers.');
            }
            if (! isset($data['correct'])) {
                $fail('correct', 'Choose which answer is the correct one.');
            }
            if (collect($options)->where('is_correct', true)->isEmpty()) {
                $fail('correct', 'The answer marked as correct is empty. Choose a filled-in answer.');
            }
        }

        return [$question, $options];
    }

    /** One attempt with the student's answers, for staff. */
    public function attempt(\App\Models\QuizAttempt $attempt)
    {
        return view('admin.quizzes.attempt', ['attempt' => $attempt->load('student'), 'quiz' => $attempt->quiz->load('questions.options')]);
    }
}
