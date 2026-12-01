<?php

namespace App\Support;

use App\Mail\CertificateIssued;
use App\Models\Application;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Works out whether a student has completed a course, and issues the certificate when they have.
 * A course is complete when every published lesson is marked complete, every published quiz is
 * passed and every published assignment is passed.
 */
class Completion
{
    /** What the course asks for and how much of it the student has done. */
    public static function standing(Student $student, Course $course): array
    {
        $lessons = $student->progressFor($course);

        $quizzes = $course->quizzes()->where('is_published', true)->get();
        $quizzesPassed = $quizzes->filter(fn ($quiz) => $quiz->attempts()->where('student_id', $student->id)->where('passed', true)->exists())->count();

        $assignments = $course->assignments()->where('is_published', true)->get();
        $assignmentsPassed = $assignments->filter(fn ($assignment) => $assignment->submissions()->where('student_id', $student->id)->where('status', 'marked')->get()->contains(fn ($submission) => $submission->passed()))->count();

        $required = $lessons['total'] + $quizzes->count() + $assignments->count();
        $done = $lessons['done'] + $quizzesPassed + $assignmentsPassed;

        return [
            'lessons' => ['done' => $lessons['done'], 'total' => $lessons['total']],
            'quizzes' => ['done' => $quizzesPassed, 'total' => $quizzes->count()],
            'assignments' => ['done' => $assignmentsPassed, 'total' => $assignments->count()],
            // A course with nothing published cannot be completed.
            'complete' => $required > 0 && $done === $required,
        ];
    }

    /** Call after anything that can finish a course. Issues the certificate once, and only for an enrolled student. */
    public static function check(Student $student, Course $course): ?Certificate
    {
        $application = Application::where('student_id', $student->id)->where('course_id', $course->id)->where('status', 'enrolled')->whereNull('completed_at')->first();

        if (! $application || ! self::standing($student, $course)['complete']) {
            return null;
        }

        $certificate = DB::transaction(function () use ($application, $student, $course) {
            $application->forceFill(['completed_at' => now()])->save();

            $certificate = Certificate::create([
                // A placeholder until the row has its id, which the final number is built from.
                'number' => 'PENDING-' . bin2hex(random_bytes(8)),
                'holder_name' => $student->name,
                'course_title' => $course->title,
                'issued_on' => now()->toDateString(),
                'status' => 'valid',
                'student_id' => $student->id,
                'course_id' => $course->id,
            ]);
            // The same pattern as the classroom certificates (AFI-A-2026-0001), with CMP for a certificate of completion.
            $certificate->update(['number' => 'AFI-CMP-' . now()->format('Y') . '-' . str_pad((string) $certificate->id, 4, '0', STR_PAD_LEFT)]);

            return $certificate;
        });

        try {
            Mail::to($student->email)->send(new CertificateIssued($certificate));
        } catch (\Throwable $e) {
            Log::warning('Certificate email could not be sent: ' . $e->getMessage());
        }

        return $certificate;
    }
}
