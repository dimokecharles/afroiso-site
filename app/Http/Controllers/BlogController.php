<?php

namespace App\Http\Controllers;

use App\Models\Post;

class BlogController extends Controller
{
    public function index()
    {
        return view('blog.index', ['posts' => Post::published()->simplePaginate(9)]);
    }

    public function show(Post $post)
    {
        // Staff who are signed in can open a draft to check it before it is published.
        abort_unless($post->isLive() || auth('web')->check(), 404);

        return view('blog.show', [
            'post' => $post,
            'more' => Post::published()->where('id', '!=', $post->id)->limit(3)->get(),
        ]);
    }
}
