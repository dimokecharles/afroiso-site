@extends('layouts.admin')
@section('title', 'Testimonials')

@section('content')
<div class="head">
    <h1>Testimonials</h1>
    <a class="btn" href="{{ route('admin.testimonials.create') }}">Add a testimonial</a>
</div>
<div class="panel table-wrap">
    <p class="muted">Quotes from clients and learners, shown on the homepage. Only add words a person really gave you, and ask them before you publish their name.</p>
    <table>
        <thead><tr><th>Name</th><th>Role</th><th>Quote</th><th>Status</th><th><span class="vh">Actions</span></th></tr></thead>
        <tbody>
            @forelse ($testimonials as $testimonial)
                <tr>
                    <td>{{ $testimonial->name }}</td>
                    <td>{{ $testimonial->role }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($testimonial->quote, 90) }}</td>
                    <td><span @class(['tag', 'tag--ok' => $testimonial->is_published, 'tag--off' => ! $testimonial->is_published])>{{ $testimonial->is_published ? 'Published' : 'Hidden' }}</span></td>
                    <td class="actions">
                        <a href="{{ route('admin.testimonials.edit', $testimonial) }}">Edit</a>
                        <form method="post" action="{{ route('admin.testimonials.destroy', $testimonial) }}" onsubmit="return confirm('Delete this testimonial?')">
                            @csrf @method('delete')
                            <button class="link-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No testimonials yet. The section appears on the homepage once one is published.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
