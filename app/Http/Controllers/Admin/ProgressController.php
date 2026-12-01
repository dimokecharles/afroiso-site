<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Course;
use App\Models\LessonProgress;

/** How far each enrolled student has got through a course. */
class ProgressController extends Controller
{
    public function index(Course $course)
    {
        $lessonIds = $course->publishedLessonIds();
        $total = count($lessonIds);

        $rows = Application::with(['student', 'intake'])
            ->where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->get()
            ->map(function (Application $application) use ($lessonIds, $total) {
                $done = LessonProgress::where('student_id', $application->student_id)->whereIn('lesson_id', $lessonIds);

                return [
                    'application' => $application,
                    'completed' => $application->completed_at,
                    'student' => $application->student,
                    'done' => $count = (clone $done)->count(),
                    'percent' => $total > 0 ? (int) round($count / $total * 100) : 0,
                    'last' => (clone $done)->max('completed_at'),
                ];
            })
            ->sortByDesc('percent')
            ->values();

        return view('admin.enrolments.progress', [
            'course' => $course,
            'quizzes' => $course->quizzes()->withCount('attempts')->get(),
            'rows' => $rows,
            'total' => $total,
            'finished' => $total > 0 ? $rows->where('percent', 100)->count() : 0,
            'notStarted' => $rows->where('done', 0)->count(),
            'average' => $rows->isNotEmpty() ? (int) round($rows->avg('percent')) : 0,
        ]);
    }
}
