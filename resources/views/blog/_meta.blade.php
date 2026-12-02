<div class="post-meta">
    @if ($post->published_at)
        <span><i class="fa-regular fa-calendar" aria-hidden="true"></i><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time></span>
    @endif
    @if ($post->author)
        <span><i class="fa-regular fa-user" aria-hidden="true"></i>{{ $post->author }}</span>
    @endif
    <span><i class="fa-regular fa-clock" aria-hidden="true"></i>{{ $post->readingMinutes() }} min read</span>
</div>
