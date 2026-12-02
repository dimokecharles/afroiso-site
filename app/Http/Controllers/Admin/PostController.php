<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Support\PublicImage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Blog articles. */
class PostController extends Controller
{
    public function index()
    {
        return view('admin.posts.index', ['posts' => Post::orderByRaw('published_at is null desc')->orderByDesc('published_at')->orderByDesc('id')->paginate(30)]);
    }

    public function create()
    {
        return view('admin.posts.form', ['post' => new Post(['is_published' => false, 'author' => auth()->user()?->name])]);
    }

    public function store(Request $request)
    {
        Post::create($this->validated($request));

        return redirect()->route('admin.posts.index')->with('status', 'Article saved.');
    }

    public function edit(Post $post)
    {
        return view('admin.posts.form', ['post' => $post]);
    }

    public function update(Request $request, Post $post)
    {
        $post->update($this->validated($request, $post));

        return redirect()->route('admin.posts.index')->with('status', 'Article saved.');
    }

    public function destroy(Post $post)
    {
        PublicImage::remove($post->cover_path);
        $post->delete();

        return redirect()->route('admin.posts.index')->with('status', 'Article deleted.');
    }

    private function validated(Request $request, ?Post $post = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title', ''))]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('posts', 'slug')->ignore($post?->id)],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:100000'],
            'author' => ['nullable', 'string', 'max:120'],
            'published_at' => ['nullable', 'date'],
            'cover' => PublicImage::RULES,
        ]);

        unset($data['cover']);
        $data['is_published'] = $request->boolean('is_published');
        // No date given: a published article gets today's date, and keeps the date it already had.
        $data['published_at'] = ! empty($data['published_at'])
            ? Carbon::parse($data['published_at'])->startOfDay()
            : ($data['is_published'] ? ($post?->published_at ?? now()) : $post?->published_at);

        if ($request->hasFile('cover')) {
            PublicImage::remove($post?->cover_path);
            $data['cover_path'] = PublicImage::store($request->file('cover'));
        }

        return $data;
    }
}
