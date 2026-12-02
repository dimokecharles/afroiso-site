<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\TeamPackage;
use App\Models\TeamPurchase;
use Illuminate\Http\Request;

/** Team packages on offer, and the packages companies have bought. */
class TeamPackageController extends Controller
{
    public function index()
    {
        return view('admin.team-packages.index', [
            'packages' => TeamPackage::with('course')->withCount('purchases')->orderBy('course_id')->orderBy('seats')->get(),
            'purchases' => TeamPurchase::with(['order', 'course', 'members.application'])->latest()->limit(100)->get(),
        ]);
    }

    public function create()
    {
        return view('admin.team-packages.form', ['package' => new TeamPackage(['is_active' => true]), 'courses' => Course::orderBy('title')->get()]);
    }

    public function store(Request $request)
    {
        TeamPackage::create($this->validated($request));

        return redirect()->route('admin.team-packages.index')->with('status', 'Team package created.');
    }

    public function edit(TeamPackage $teamPackage)
    {
        return view('admin.team-packages.form', ['package' => $teamPackage, 'courses' => Course::orderBy('title')->get()]);
    }

    public function update(Request $request, TeamPackage $teamPackage)
    {
        $teamPackage->update($this->validated($request));

        return redirect()->route('admin.team-packages.index')->with('status', 'Team package saved. Packages already bought keep the seats and price they were bought with.');
    }

    public function destroy(TeamPackage $teamPackage)
    {
        $teamPackage->delete();

        return back()->with('status', 'Team package deleted. Packages already bought are not affected.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:255'],
            'seats' => ['required', 'integer', 'min:2', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
        ]);

        return $data + ['is_active' => $request->boolean('is_active')];
    }
}
