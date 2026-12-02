<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\Student;

/**
 * Working through a course in order. When a course is set to "in order":
 *  - a lesson opens once every lesson before it is completed;
 *  - a module's quiz or assignment opens once that module's lessons are completed;
 *  - the final quiz or assignment opens once every lesson is completed.
 * Courses without the setting leave everything open.
 */
class CourseAccess
{
    /** The published lessons a student cannot open yet, as lesson ids. */
    public static function lockedLessonIds(Student $student, Course $course): array
    {
        if (! $course->is_sequential) {
            return [];
        }

        $done = $student->completedLessonIds($course);
        $locked = [];
        $open = true;

        foreach ($course->publishedLessonIds() as $id) {
            if (! $open) {
                $locked[] = $id;
            }
            // Everything after the first lesson that is not completed stays closed.
            $open = $open && in_array($id, $done, true);
        }

        return $locked;
    }

    public static function lessonLocked(Student $student, Lesson $lesson): bool
    {
        return in_array($lesson->id, self::lockedLessonIds($student, $lesson->module->course), true);
    }

    /** Is this quiz or assignment still closed to the student? */
    public static function assessmentLocked(Student $student, Quiz|Assignment $item): bool
    {
        $course = $item->course;
        if (! $course->is_sequential) {
            return false;
        }

        $needed = $item->module_id
            ? Lesson::where('module_id', $item->module_id)->where('is_published', true)->pluck('id')->all()
            : $course->publishedLessonIds();

        return array_diff($needed, $student->completedLessonIds($course)) !== [];
    }
}
