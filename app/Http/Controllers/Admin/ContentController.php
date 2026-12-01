<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Course content: the modules and lessons students work through in the student portal. */
class ContentController extends Controller
{
    /** Files for download: documents, slides, spreadsheets, pictures and zip files, up to 10 MB each. */
    private const FILE_RULES = ['file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,jpg,jpeg,png', 'max:10240'];

    public function index(Course $course)
    {
        return view('admin.content.index', ['course' => $course, 'modules' => $course->modules()->with(['lessons.files', 'quizzes', 'assignments'])->get(), 'finalAssignments' => $course->assignments()->whereNull('module_id')->get(), 'finalQuizzes' => $course->quizzes()->whereNull('module_id')->withCount('questions')->get()]);
    }

    public function storeModule(Request $request, Course $course)
    {
        $data = $this->moduleData($request);
        $course->modules()->create($data + ['position' => $data['position'] ?? ((int) $course->modules()->max('position') + 10)]);

        return redirect()->route('admin.content.index', $course)->with('status', 'Module added.');
    }

    public function updateModule(Request $request, Module $module)
    {
        $data = $this->moduleData($request);
        $module->update($data + ['position' => $data['position'] ?? $module->position]);

        return redirect()->route('admin.content.index', $module->course)->with('status', 'Module saved.');
    }

    public function destroyModule(Module $module)
    {
        $course = $module->course;
        $paths = LessonFile::whereIn('lesson_id', $module->lessons()->pluck('id'))->pluck('path')->all();
        $module->delete();
        Storage::disk('local')->delete($paths);

        return redirect()->route('admin.content.index', $course)->with('status', 'Module deleted, with its lessons.');
    }

    public function createLesson(Module $module)
    {
        return view('admin.content.lesson', ['module' => $module, 'lesson' => new Lesson(['is_published' => true])]);
    }

    public function storeLesson(Request $request, Module $module)
    {
        $data = $this->lessonData($request);
        $lesson = $module->lessons()->create($data + ['position' => $data['position'] ?? ((int) $module->lessons()->max('position') + 10)]);
        $this->keepFile($request, $lesson);

        return redirect()->route('admin.lessons.edit', $lesson)->with('status', 'Lesson added. You can add files for download below.');
    }

    public function editLesson(Lesson $lesson)
    {
        return view('admin.content.lesson', ['module' => $lesson->module, 'lesson' => $lesson->load('files')]);
    }

    public function updateLesson(Request $request, Lesson $lesson)
    {
        $data = $this->lessonData($request);
        $lesson->update($data + ['position' => $data['position'] ?? $lesson->position]);
        $this->keepFile($request, $lesson);

        return redirect()->route('admin.lessons.edit', $lesson)->with('status', 'Lesson saved.');
    }

    public function destroyLesson(Lesson $lesson)
    {
        $course = $lesson->module->course;
        $paths = $lesson->files()->pluck('path')->all();
        $lesson->delete();
        Storage::disk('local')->delete($paths);

        return redirect()->route('admin.content.index', $course)->with('status', 'Lesson deleted.');
    }

    public function file(LessonFile $file)
    {
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->download($file->path, $file->original_name);
    }

    public function destroyFile(LessonFile $file)
    {
        $lesson = $file->lesson;
        Storage::disk('local')->delete($file->path);
        $file->delete();

        return redirect()->route('admin.lessons.edit', $lesson)->with('status', 'File removed.');
    }

    private function moduleData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
    }

    private function lessonData(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:200000'],
            'video_url' => ['nullable', 'url:http,https', 'max:500'],
            'minutes' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'file' => ['nullable', ...self::FILE_RULES],
            'file_title' => ['nullable', 'string', 'max:255'],
        ]);
        unset($data['file'], $data['file_title']);

        return $data + ['is_published' => $request->boolean('is_published')];
    }

    private function keepFile(Request $request, Lesson $lesson): void
    {
        if (! $request->hasFile('file')) {
            return;
        }

        $file = $request->file('file');
        $lesson->files()->create([
            'title' => trim((string) $request->input('file_title')) ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
            'path' => $file->store('lessons/' . $lesson->id, 'local'),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);
    }
}
