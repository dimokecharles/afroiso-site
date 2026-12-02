@extends('layouts.admin')
@section('title', 'Application ' . $application->reference())

@php
    $student = $application->student;
    $missing = $application->missingDocuments();
@endphp

@section('content')
<div class="head">
    <div>
        <h1>Application {{ $application->reference() }}</h1>
        <p class="sub"><span @class(['tag', 'tag--new' => $application->status === 'submitted', 'tag--ok' => $application->status === 'enrolled', 'tag--bad' => $application->status === 'rejected', 'tag--off' => $application->status === 'needs-info'])>{{ $application->statusLabel() }}</span> Received {{ $application->created_at->format('j F Y, H:i') }}</p>
    </div>
    <div class="head__actions">
        <a class="btn btn--plain" href="{{ route('admin.applications.index') }}">Back to applications</a>
        @if ($student->contact_id && auth()->user()->canAccess('contacts'))
            <a class="btn" href="{{ route('admin.contacts.show', $student->contact_id) }}">Open contact</a>
        @endif
    </div>
</div>

<div class="two-col">
    <div>
        <div class="panel">
            <h2>Course</h2>
            <dl class="detail">
                <div><dt>Course</dt><dd>{{ $application->course?->title }}</dd></div>
                <div><dt>Intake</dt><dd>{{ $application->intake ? $application->intake->label() : 'No intake chosen' }}</dd></div>
                <div><dt>Fee</dt><dd>{{ $application->fee() !== null ? 'US$' . number_format((float) $application->fee(), 2) : 'Not set' }}</dd></div>
                <div><dt>Paying</dt><dd>@if ($application->team_seat_id)Already paid with a team package{{ $application->teamSeat?->purchase?->order ? ' (' . $application->teamSeat->purchase->order->organisation . ', ' . $application->teamSeat->purchase->order->reference . ')' : '' }}. Approving enrols the student straight away.@else{{ $application->is_sponsored ? 'Company: ' . $student->employer : 'The student' }}@endif</dd></div>
                @if ($application->order)
                    <div><dt>Invoice</dt><dd>
                        @if (auth()->user()->canAccess('payments'))
                            <a href="{{ route('admin.orders.show', $application->order) }}">{{ $application->order->reference }}</a>
                        @else
                            {{ $application->order->reference }}
                        @endif
                        ({{ $application->order->statusLabel() }})
                    </dd></div>
                @endif
            </dl>
        </div>
        <div class="panel">
            <h2>Student</h2>
            <dl class="detail">
                <div><dt>Name for the certificate</dt><dd>{{ $student->name }}</dd></div>
                <div><dt>Date of birth</dt><dd>{{ $student->date_of_birth?->format('j F Y') }}</dd></div>
                <div><dt>Nationality</dt><dd>{{ $student->nationality }}</dd></div>
                @if ($student->id_number)
                    <div><dt>{{ $student->idTypeLabel() }} number</dt><dd>{{ $student->id_number }}</dd></div>
                @endif
                @if ($student->qualificationLabel())
                    <div><dt>Highest qualification</dt><dd>{{ $student->qualificationLabel() }}{{ $student->qualification_institution ? ', ' . $student->qualification_institution : '' }}{{ $student->qualification_year ? ' (' . $student->qualification_year . ')' : '' }}</dd></div>
                @endif
                <div><dt>Email</dt><dd><a href="mailto:{{ $student->email }}">{{ $student->email }}</a></dd></div>
                <div><dt>Phone</dt><dd>{{ $student->phone }}</dd></div>
                @if ($student->whatsapp)
                    <div><dt>WhatsApp</dt><dd>{{ $student->whatsapp }}</dd></div>
                @endif
                <div><dt>Address</dt><dd>{!! nl2br(e($student->address)) !!}<br>{{ $student->country }}</dd></div>
                @if ($student->employer || $student->job_title)
                    <div><dt>Work</dt><dd>{{ collect([$student->job_title, $student->employer])->filter()->implode(', ') }}</dd></div>
                @endif
                <div><dt>Portal account</dt><dd>{{ $student->is_active ? 'Open since ' . $student->activated_at?->format('j F Y') : 'Not open yet (opens when the invoice is paid)' }}</dd></div>
                <div><dt>Accepted the terms</dt><dd>{{ $application->accepted_terms_at?->format('j F Y, H:i') }}</dd></div>
            </dl>
        </div>
    </div>
    <div>
        <div class="panel">
            <h2>Documents</h2>
            @if ($missing && $application->isOpen())
                <p class="errors">Missing: {{ collect($missing)->map(fn ($kind) => \App\Models\Application::DOCUMENTS[$kind])->implode('; ') }}.</p>
            @endif
            <ul class="doc-list">
                @forelse ($application->documents as $document)
                    <li>
                        <i class="fa-solid {{ $document->mime === 'application/pdf' ? 'fa-file-pdf' : 'fa-file-image' }}" aria-hidden="true"></i>
                        <span><a href="{{ route('admin.applications.document', [$application, $document]) }}" target="_blank" rel="noopener">{{ $document->kindLabel() }}</a>
                        <small>{{ $document->original_name }}, {{ $document->sizeLabel() }}, added {{ $document->created_at->format('j M Y') }}</small></span>
                    </li>
                @empty
                    <li>No documents uploaded.</li>
                @endforelse
            </ul>
            <p class="muted">These are personal documents. Open them only to review this application.</p>
        </div>
        <div class="panel">
            <h2>Decision</h2>
            @if ($application->isOpen())
                <form method="post" action="{{ route('admin.applications.update', $application) }}" class="form">
                    @csrf @method('put')
                    <div class="field">
                        <label for="review_note">Message to the student</label>
                        <textarea id="review_note" name="review_note" rows="5">{{ old('review_note', $application->status === 'needs-info' ? $application->review_note : '') }}</textarea>
                        <small>Needed when you ask for more: say exactly what to send. Optional when you decline. Not used when you approve.</small>
                    </div>
                    <div class="form__actions">
                        @if ($application->team_seat_id)
                            <button class="btn" type="submit" name="action" value="approve" onclick="return confirm('Approve this application? The place is already paid for, so the student is enrolled straight away.')">Approve and enrol</button>
                        @else
                            <button class="btn" type="submit" name="action" value="approve" onclick="return confirm('Approve this application? An invoice is raised and the pay link is emailed to the student.')">Approve and send invoice</button>
                        @endif
                        <button class="btn btn--plain" type="submit" name="action" value="needs-info">Ask for more</button>
                        <button class="btn btn--plain" type="submit" name="action" value="reject" onclick="return confirm('Decline this application? The student is told by email.')">Decline</button>
                    </div>
                </form>
            @else
                <dl class="detail">
                    <div><dt>Decision</dt><dd>{{ $application->statusLabel() }}</dd></div>
                    @if ($application->reviewed_at)
                        <div><dt>By</dt><dd>{{ $application->reviewer?->name ?? 'Staff' }}, {{ $application->reviewed_at->format('j F Y, H:i') }}</dd></div>
                    @endif
                    @if ($application->review_note)
                        <div><dt>Message to the student</dt><dd>{!! nl2br(e($application->review_note)) !!}</dd></div>
                    @endif
                </dl>
            @endif
        </div>
    </div>
</div>
@endsection
