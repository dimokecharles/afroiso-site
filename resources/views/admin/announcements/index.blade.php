@extends('layouts.admin')
@section('title', 'Announcements')

@section('content')
<div class="head"><h1>Announcements</h1></div>
<div class="panel">
    <h2>New announcement</h2>
    @if ($courses->isEmpty() && ! $canWriteToAll)
        <p class="errors">Your login is not linked to any course yet, so you cannot send announcements. Ask an administrator to link you to your courses under Staff logins.</p>
    @else
        <form method="post" action="{{ route('admin.announcements.store') }}" class="form" onsubmit="return confirm('Publish this announcement and email it to the students? Emails cannot be taken back.')">
            @csrf
            <div class="field">
                <label for="course_id">Who is it for?</label>
                <select id="course_id" name="course_id" @required(! $canWriteToAll)>
                    @if ($canWriteToAll)
                        <option value="">All students with a portal account</option>
                    @else
                        <option value="">Choose a course</option>
                    @endif
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((int) old('course_id') === $course->id)>Students enrolled on {{ $course->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="title">Heading</label>
                <input id="title" name="title" type="text" maxlength="200" value="{{ old('title') }}" required>
            </div>
            <div class="field">
                <label for="body">Message</label>
                <textarea id="body" name="body" rows="6" required>{{ old('body') }}</textarea>
                <small>It appears on the Announcements page of the student portal and is emailed to the students it is for, except those who switched announcement emails off.</small>
            </div>
            <div class="form__actions"><button class="btn" type="submit">Publish and email</button></div>
        </form>
    @endif
</div>
<div class="panel">
    <h2>Published</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Heading</th><th>For</th><th>By</th><th>Emails sent</th><th><span class="vh">Actions</span></th></tr></thead>
            <tbody>
                @forelse ($announcements as $announcement)
                    <tr>
                        <td>{{ $announcement->created_at->format('j M Y, H:i') }}</td>
                        <td>{{ $announcement->title }}</td>
                        <td>{{ $announcement->course?->title ?? 'All students' }}</td>
                        <td>{{ $announcement->author?->name ?? 'Staff' }}</td>
                        <td>{{ $announcement->emailed_count }}</td>
                        <td class="actions">
                            <form method="post" action="{{ route('admin.announcements.destroy', $announcement) }}" onsubmit="return confirm('Remove this announcement from the portal?')">
                                @csrf @method('delete')
                                <button class="link-danger" type="submit">Remove</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No announcements yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $announcements->links('admin._pagination') }}</div>
</div>
@endsection
