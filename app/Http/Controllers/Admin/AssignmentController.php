<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Assignments for a course: what students are asked to hand in. Marking is done on the Marking screens. */
class AssignmentController extends Controller
{
    public function create(Course $course)
    {
        return view('admin.assignments.form', ['course' => $course, 'assignment' => new Assignment(['max_mark' => 100, 'pass_mark' => 50, 'module_id' => request()->integer('module') ?: null])]);
    }

    public function store(Request $request, Course $course)
    {
        $course->assignments()->create($this->validated($request, $course));

        return redirect()->route('admin.content.index', $course)->with('status', 'Assignment added.');
    }

    public function edit(Assignment $assignment)
    {
        return view('admin.assignments.form', ['course' => $assignment->course, 'assignment' => $assignment]);
    }

    public function update(Request $request, Assignment $assignment)
    {
        $assignment->update($this->validated($request, $assignment->course));

        return redirect()->route('admin.content.index', $assignment->course)->with('status', 'Assignment saved.');
    }

    public function destroy(Assignment $assignment)
    {
        $course = $assignment->course;
        $paths = $assignment->submissions()->pluck('path')->all();
        $assignment->delete();
        Storage::disk('local')->delete($paths);

        return redirect()->route('admin.content.index', $course)->with('status', 'Assignment deleted, with the work students handed in for it.');
    }

    private function validated(Request $request, Course $course): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'module_id' => ['nullable', Rule::exists('modules', 'id')->where('course_id', $course->id)],
            'instructions' => ['nullable', 'string', 'max:60000'],
            'max_mark' => ['required', 'integer', 'min:1', 'max:1000'],
            'pass_mark' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        return $data + ['is_published' => $request->boolean('is_published')];
    }
}
