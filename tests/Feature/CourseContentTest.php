<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Module;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseContentTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->course = Course::create(['title' => 'Internal Auditor', 'slug' => 'internal-auditor', 'fee' => 250, 'delivery' => 'E-learning', 'is_published' => true]);
        $this->editor = User::factory()->create(['role' => 'content']);
    }

    private function student(string $email = 'tendai@example.com', ?Course $enrolledOn = null, string $status = 'enrolled'): Student
    {
        $student = Student::create(['name' => 'Tendai Ncube', 'email' => $email, 'password' => 'correct-horse-9']);
        $student->activate();
        if ($enrolledOn) {
            Application::create(['student_id' => $student->id, 'course_id' => $enrolledOn->id, 'status' => $status]);
        }

        return $student;
    }

    public function test_staff_build_modules_and_lessons_with_a_video_and_files(): void
    {
        $this->actingAs($this->editor)->get('/admin/courses/internal-auditor/content')->assertOk()->assertSee('Add a module');
        $this->actingAs($this->editor)->post('/admin/courses/internal-auditor/modules', ['title' => 'Module 1: Audit principles', 'summary' => 'Why audits exist.'])->assertRedirect();
        $module = Module::first();
        $this->assertSame(10, $module->position);

        $this->actingAs($this->editor)->get('/admin/modules/' . $module->id . '/lessons/create')->assertOk()->assertSee('Add a lesson');
        $this->actingAs($this->editor)->post('/admin/modules/' . $module->id . '/lessons', [
            'title' => 'What is an audit?', 'body' => "## Definition\n\n- Systematic\n- Independent", 'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'minutes' => 15, 'is_published' => 1, 'file' => UploadedFile::fake()->create('checklist.pdf', 300, 'application/pdf'), 'file_title' => 'Audit checklist',
        ])->assertRedirect();

        $lesson = Lesson::first();
        $this->assertTrue($lesson->is_published);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0', $lesson->videoEmbedUrl());
        $file = LessonFile::first();
        $this->assertSame('Audit checklist', $file->title);
        Storage::disk('local')->assertExists($file->path);

        $this->actingAs($this->editor)->get('/admin/lessons/' . $lesson->id . '/edit')->assertOk()->assertSee('Audit checklist')->assertSee('checklist.pdf');
        $this->actingAs($this->editor)->get('/admin/lesson-files/' . $file->id)->assertOk();
        $this->actingAs($this->editor)->get('/admin/courses/internal-auditor/content')->assertOk()->assertSee('What is an audit?');

        $this->actingAs($this->editor)->put('/admin/lessons/' . $lesson->id, ['title' => 'What is an audit?', 'video_url' => 'not a link'])->assertSessionHasErrors('video_url');
        $this->actingAs($this->editor)->post('/admin/modules/' . $module->id . '/lessons', ['title' => 'Bad file', 'file' => UploadedFile::fake()->create('run.exe', 10)])->assertSessionHasErrors('file');
        $this->actingAs($this->editor)->put('/admin/lessons/' . $lesson->id, ['title' => 'What is an audit?'])->assertRedirect();
        $this->assertFalse($lesson->fresh()->is_published);

        $this->actingAs($this->editor)->delete('/admin/modules/' . $module->id)->assertRedirect();
        $this->assertSame(0, Lesson::count());
        $this->assertSame(0, LessonFile::count());
        Storage::disk('local')->assertMissing($file->path);
        $this->actingAs(User::factory()->create(['role' => 'sales']))->get('/admin/courses/internal-auditor/content')->assertStatus(403);
    }

    public function test_video_links_from_youtube_and_vimeo_play_inside_the_lesson(): void
    {
        $embed = fn (string $url) => (new Lesson(['video_url' => $url]))->videoEmbedUrl();

        $this->assertSame('https://www.youtube-nocookie.com/embed/abc123XYZ_-?rel=0', $embed('https://www.youtube.com/watch?v=abc123XYZ_-&t=30s'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/abc123XYZ_-?rel=0', $embed('https://www.youtube.com/watch?feature=share&v=abc123XYZ_-'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/abc123XYZ_-?rel=0', $embed('https://youtube.com/shorts/abc123XYZ_-'));
        $this->assertSame('https://player.vimeo.com/video/123456789', $embed('https://vimeo.com/123456789'));
        $this->assertSame('https://player.vimeo.com/video/123456789?h=abcdef1234', $embed('https://vimeo.com/123456789/abcdef1234'));
        $this->assertNull($embed('https://example.com/video.mp4'));
        $this->assertNull($embed('javascript:alert(1)'));
    }

    public function test_enrolled_student_works_through_the_lessons(): void
    {
        $module = $this->course->modules()->create(['title' => 'Module 1', 'position' => 10]);
        $second = $this->course->modules()->create(['title' => 'Module 2', 'position' => 20]);
        $one = $module->lessons()->create(['title' => 'Lesson one', 'body' => "## Heading\n\nSome <b>text</b>", 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'position' => 10]);
        $hidden = $module->lessons()->create(['title' => 'Draft lesson', 'position' => 20, 'is_published' => false]);
        $two = $second->lessons()->create(['title' => 'Lesson two', 'video_url' => 'https://example.com/clip', 'position' => 10]);
        $path = UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')->store('lessons/' . $one->id, 'local');
        $file = $one->files()->create(['title' => 'Course notes', 'original_name' => 'notes.pdf', 'path' => $path, 'mime' => 'application/pdf', 'size' => 102400]);
        $student = $this->student('tendai@example.com', $this->course);

        $this->actingAs($student, 'student')->get('/student')->assertOk()->assertSee('/student/courses/internal-auditor', false);
        $this->actingAs($student, 'student')->get('/student/courses/internal-auditor')
            ->assertOk()->assertSee('Lesson one')->assertSee('Lesson two')->assertDontSee('Draft lesson')->assertSee('2 lessons');
        $this->actingAs($student, 'student')->get('/student/lessons/' . $one->id)
            ->assertOk()
            ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('<h2>Heading</h2>', false)
            ->assertSee('Some &lt;b&gt;text&lt;/b&gt;', false)
            ->assertSee('Course notes')
            ->assertSee('Lesson 1 of 2')
            ->assertSee('/student/lessons/' . $two->id, false);
        $this->actingAs($student, 'student')->get('/student/lessons/' . $two->id)->assertOk()->assertSee('Watch the video')->assertSee('/student/lessons/' . $one->id, false);
        $this->actingAs($student, 'student')->get('/student/lessons/' . $hidden->id)->assertNotFound();
        $this->actingAs($student, 'student')->get('/student/files/' . $file->id)->assertOk()->assertDownload('notes.pdf');
    }

    public function test_content_is_closed_to_everyone_who_is_not_enrolled(): void
    {
        $module = $this->course->modules()->create(['title' => 'Module 1']);
        $lesson = $module->lessons()->create(['title' => 'Lesson one']);
        $path = UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')->store('lessons/' . $lesson->id, 'local');
        $file = $lesson->files()->create(['title' => 'Notes', 'original_name' => 'notes.pdf', 'path' => $path, 'size' => 1]);
        $urls = ['/student/courses/internal-auditor', '/student/lessons/' . $lesson->id, '/student/files/' . $file->id];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/student/login');
        }

        $other = Course::create(['title' => 'Other', 'slug' => 'other', 'fee' => 100, 'delivery' => 'E-learning', 'is_published' => true]);
        $elsewhere = $this->student('elsewhere@example.com', $other);
        $unpaid = $this->student('unpaid@example.com', $this->course, 'approved');

        foreach ([$elsewhere, $unpaid] as $student) {
            foreach ($urls as $url) {
                $this->actingAs($student, 'student')->get($url)->assertStatus(403);
            }
        }
    }
}
