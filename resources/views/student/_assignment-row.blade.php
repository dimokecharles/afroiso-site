@php $latest = $item['latest']; @endphp
<li>
    <a href="{{ route('student.assignment', $item['assignment']) }}" @class(['is-done' => $latest && $latest->passed(), 'is-quiz'])>
        <i class="fa-solid {{ $latest && $latest->passed() ? 'fa-circle-check' : 'fa-file-arrow-up' }}" aria-hidden="true"></i>
        <span>Assignment: {{ $item['assignment']->title }}</span>
        <small>
            @if (! $latest)
                To hand in
            @elseif ($latest->status === 'submitted')
                Handed in, waiting for a mark
            @elseif ($latest->status === 'resubmit')
                Please resubmit
            @else
                {{ $latest->passed() ? 'Passed' : 'Not passed' }}, {{ $latest->percent() }}%
            @endif
        </small>
    </a>
</li>
