<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Intake;
use Illuminate\Http\Request;

/** Intakes are managed on the course's edit page. */
class IntakeController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $course->intakes()->create($this->validated($request));

        return redirect()->to(route('admin.courses.edit', $course) . '#intakes')->with('status', 'Intake added.');
    }

    public function update(Request $request, Intake $intake)
    {
        $intake->update($this->validated($request));

        return redirect()->to(route('admin.courses.edit', $intake->course) . '#intakes')->with('status', 'Intake saved.');
    }

    public function destroy(Intake $intake)
    {
        $course = $intake->course;

        // An intake people have enrolled on is closed instead of deleted, so their enrolments keep their date.
        if ($intake->enrolments()->exists()) {
            $intake->update(['is_open' => false]);

            return redirect()->to(route('admin.courses.edit', $course) . '#intakes')->with('status', 'People have enrolled on this intake, so it was closed instead of deleted.');
        }

        $intake->delete();

        return redirect()->to(route('admin.courses.edit', $course) . '#intakes')->with('status', 'Intake deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'fee' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        return $data + ['is_open' => $request->boolean('is_open')];
    }
}
