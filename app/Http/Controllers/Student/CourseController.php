<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\LessonProgress;
use App\Models\Student;
use App\Support\Completion;
use App\Support\CourseAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Course content in the student portal. A student sees the content of the courses they are enrolled on (paid), and nothing else. */
class CourseController extends Controller
{
    public function show(Request $request, Course $course)
    {
        $this->authorise($request->user('student'), $course);

        $student = $request->user('student');
        $modules = $course->modules()->with(['lessons' => fn ($query) => $query->where('is_published', true)])->get();
        $done = $student->completedLessonIds($course);

        return view('student.course', [
            'course' => $course,
            'modules' => $modules,
            'done' => $done,
            'progress' => $student->progressFor($course),
            'assignments' => $course->assignments()->where('is_published', true)->get()->map(fn ($assignment) => ['assignment' => $assignment, 'latest' => $assignment->latestFor($student)]),
            'quizzes' => $course->quizzes()->where('is_published', true)->get()->map(fn ($quiz) => ['quiz' => $quiz, 'standing' => $quiz->standingFor($student)]),
            // Where to carry on: the first lesson that is not completed yet.
            'continue' => $modules->flatMap->lessons->first(fn (Lesson $lesson) => ! in_array($lesson->id, $done, true)),
            'standing' => Completion::standing($student, $course),
            'locked' => CourseAccess::lockedLessonIds($student, $course),
            'lockedItems' => fn ($item) => CourseAccess::assessmentLocked($student, $item),
            'certificate' => $student->certificates()->where('course_id', $course->id)->first(),
        ]);
    }

    public function lesson(Request $request, Lesson $lesson)
    {
        $course = $lesson->module->course;
        $student = $request->user('student');
        $this->authorise($student, $course);
        abort_unless($lesson->is_published, 404);

        if (CourseAccess::lessonLocked($student, $lesson)) {
            return redirect()->route('student.course', $course)->withErrors('That lesson opens when you have completed the lessons before it.');
        }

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
            'completed' => $student->progress()->where('lesson_id', $lesson->id)->exists(),
            // The course outline beside the lesson.
            'outline' => $course->modules()->with(['lessons' => fn ($query) => $query->where('is_published', true)])->get(),
            'done' => $student->completedLessonIds($course),
            'locked' => CourseAccess::lockedLessonIds($student, $course),
        ]);
    }

    /** Mark a lesson as completed, or undo that. Completing a lesson moves on to the next one. */
    public function complete(Request $request, Lesson $lesson)
    {
        $student = $request->user('student');
        $course = $lesson->module->course;
        $this->authorise($student, $course);
        abort_unless($lesson->is_published, 404);
        abort_if(CourseAccess::lessonLocked($student, $lesson), 403, 'Complete the earlier lessons first.');

        if ($request->boolean('undo')) {
            $student->progress()->where('lesson_id', $lesson->id)->delete();

            return redirect()->route('student.lesson', $lesson)->with('status', 'Marked as not completed.');
        }

        LessonProgress::firstOrCreate(['student_id' => $student->id, 'lesson_id' => $lesson->id], ['completed_at' => now()]);

        if (Completion::check($student, $course)) {
            return redirect()->route('student.course', $course)->with('status', 'Congratulations. You have completed the course and your certificate is ready.');
        }

        $ids = $course->publishedLessonIds();
        $next = $ids[array_search($lesson->id, $ids, true) + 1] ?? null;

        if ($next) {
            return redirect()->route('student.lesson', $next)->with('status', 'Lesson completed. Here is the next one.');
        }

        $finished = $student->progressFor($course)['percent'] === 100;

        return redirect()->route('student.course', $course)->with('status', $finished ? 'Well done. You have completed every lesson in this course.' : 'Lesson completed. Some earlier lessons are still open.');
    }

    public function file(Request $request, LessonFile $file)
    {
        $lesson = $file->lesson;
        $this->authorise($request->user('student'), $lesson->module->course);
        abort_unless($lesson->is_published && Storage::disk('local')->exists($file->path), 404);
        abort_if(CourseAccess::lessonLocked($request->user('student'), $lesson), 403, 'Complete the earlier lessons first.');

        return Storage::disk('local')->download($file->path, $file->original_name);
    }

    private function authorise(Student $student, Course $course): void
    {
        abort_unless($student->isEnrolledOn($course), 403, 'You are not enrolled on this course.');
    }
}
