<div class="post-grid">
    @foreach ($posts as $post)
        <article class="post-card">
            <a class="post-card__image" href="{{ route('blog.show', $post) }}" tabindex="-1" aria-hidden="true">
                @if ($post->cover_path)
                    <img src="{{ asset($post->cover_path) }}" alt="" loading="lazy">
                @else
                    <span class="post-image--empty"><i class="fa-solid fa-newspaper"></i></span>
                @endif
            </a>
            <h3><a href="{{ route('blog.show', $post) }}">{{ $post->title }}</a></h3>
            @include('blog._meta', ['post' => $post])
            <p>{{ $post->summary() }}</p>
        </article>
    @endforeach
</div>
