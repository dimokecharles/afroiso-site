@extends('layouts.admin')
@section('title', 'Blog')

@section('content')
<div class="head">
    <h1>Blog</h1>
    <a class="btn" href="{{ route('admin.posts.create') }}">Write an article</a>
</div>
<div class="panel table-wrap">
    <table>
        <thead><tr><th>Title</th><th>Author</th><th>Date</th><th>Status</th><th><span class="vh">Actions</span></th></tr></thead>
        <tbody>
            @forelse ($posts as $post)
                <tr>
                    <td>{{ $post->title }}</td>
                    <td>{{ $post->author }}</td>
                    <td>{{ $post->published_at?->format('j M Y') }}</td>
                    <td><span @class(['tag', 'tag--ok' => $post->isLive(), 'tag--off' => ! $post->is_published])>{{ $post->statusLabel() }}</span></td>
                    <td class="actions">
                        <a href="{{ route('blog.show', $post) }}" target="_blank" rel="noopener">{{ $post->isLive() ? 'View' : 'Preview' }}</a>
                        <a href="{{ route('admin.posts.edit', $post) }}">Edit</a>
                        <form method="post" action="{{ route('admin.posts.destroy', $post) }}" onsubmit="return confirm('Delete this article?')">
                            @csrf @method('delete')
                            <button class="link-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No articles yet. The blog appears in the website menu once the first article is published.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="pagination">{{ $posts->links('admin._pagination') }}</div>
</div>
@endsection
