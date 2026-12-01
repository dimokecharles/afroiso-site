<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Course content in the student portal. A student sees the content of the courses they are enrolled on (paid), and nothing else. */
class CourseController extends Controller
{
    public function show(Request $request, Course $course)
    {
        $this->authorise($request->user('student'), $course);

        return view('student.course', [
            'course' => $course,
            'modules' => $course->modules()->with(['lessons' => fn ($query) => $query->where('is_published', true)])->get(),
        ]);
    }

    public function lesson(Request $request, Lesson $lesson)
    {
        $course = $lesson->module->course;
        $this->authorise($request->user('student'), $course);
        abort_unless($lesson->is_published, 404);

        // Every published lesson of the course in order, to find the one before and the one after.
        $all = $course->modules()->with(['lessons' => fn ($query) => $query->where('is_published', true)])->get()->flatMap->lessons->values();
        $index = $all->search(fn (Lesson $item) => $item->id === $lesson->id);

        return view('student.lesson', [
            'course' => $course,
            'lesson' => $lesson->load('files'),
            'previous' => $index > 0 ? $all[$index - 1] : null,
            'next' => $all[$index + 1] ?? null,
            'number' => $index + 1,
            'total' => $all->count(),
        ]);
    }

    public function file(Request $request, LessonFile $file)
    {
        $lesson = $file->lesson;
        $this->authorise($request->user('student'), $lesson->module->course);
        abort_unless($lesson->is_published && Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->download($file->path, $file->original_name);
    }

    private function authorise(Student $student, Course $course): void
    {
        abort_unless($student->isEnrolledOn($course), 403, 'You are not enrolled on this course.');
    }
}
