<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\LessonProgress;
use App\Models\QuizAttempt;
use App\Models\Student;
use App\Models\Submission;

/** Learning analytics: how many students are active, how far they get, and how they do in quizzes and assignments. */
class LearningController extends Controller
{
    public function index()
    {
        $rows = Course::orderBy('sort_order')->orderBy('title')->get()->map(function (Course $course) {
            $enrolments = Application::where('course_id', $course->id)->where('status', 'enrolled')->get(['student_id', 'completed_at']);
            $studentIds = $enrolments->pluck('student_id')->all();
            $lessonIds = $course->publishedLessonIds();
            $enrolled = count($studentIds);

            // Lessons done per student, to find who has started and the average progress.
            $done = $lessonIds && $studentIds
                ? LessonProgress::whereIn('student_id', $studentIds)->whereIn('lesson_id', $lessonIds)->selectRaw('student_id, count(*) as total')->groupBy('student_id')->pluck('total', 'student_id')
                : collect();

            // A quiz or assignment counts once per student: passed if any of their tries passed.
            $quizPairs = QuizAttempt::whereIn('quiz_id', $course->quizzes()->pluck('id'))->whereIn('student_id', $studentIds)->get(['quiz_id', 'student_id', 'passed'])->groupBy(fn ($attempt) => $attempt->quiz_id . ':' . $attempt->student_id);
            $workPairs = Submission::with('assignment')->whereIn('assignment_id', $course->assignments()->pluck('id'))->whereIn('student_id', $studentIds)->where('status', 'marked')->get()->groupBy(fn ($submission) => $submission->assignment_id . ':' . $submission->student_id);

            return [
                'course' => $course,
                'enrolled' => $enrolled,
                'active' => $studentIds ? Student::whereIn('id', $studentIds)->where('last_seen_at', '>=', now()->subDays(30))->count() : 0,
                'started' => $done->count(),
                'completed' => $completed = $enrolments->whereNotNull('completed_at')->count(),
                'completionRate' => $this->rate($completed, $enrolled),
                'averageProgress' => $enrolled && $lessonIds ? (int) round($done->sum() / ($enrolled * count($lessonIds)) * 100) : null,
                'quizPassRate' => $this->rate($quizPairs->filter(fn ($tries) => $tries->contains('passed', true))->count(), $quizPairs->count()),
                'quizTaken' => $quizPairs->count(),
                'assignmentPassRate' => $this->rate($workPairs->filter(fn ($tries) => $tries->contains(fn ($submission) => $submission->passed()))->count(), $workPairs->count()),
                'assignmentMarked' => $workPairs->count(),
            ];
        });

        $enrolledStudents = Application::where('status', 'enrolled')->distinct()->count('student_id');
        $completions = Application::where('status', 'enrolled')->whereNotNull('completed_at')->count();
        $enrolments = Application::where('status', 'enrolled')->count();

        return view('admin.learning.index', [
            'rows' => $rows,
            'enrolledStudents' => $enrolledStudents,
            'active7' => Student::where('is_active', true)->where('last_seen_at', '>=', now()->subDays(7))->count(),
            'active30' => Student::where('is_active', true)->where('last_seen_at', '>=', now()->subDays(30))->count(),
            'completionRate' => $this->rate($completions, $enrolments),
            'completions' => $completions,
            'enrolments' => $enrolments,
            'certificates' => Certificate::whereNotNull('student_id')->where('status', 'valid')->count(),
            'toMark' => Submission::where('status', 'submitted')->count(),
        ]);
    }

    /** A percentage, or null when there is nothing to measure yet. */
    private function rate(int $part, int $whole): ?int
    {
        return $whole > 0 ? (int) round($part / $whole * 100) : null;
    }
}
