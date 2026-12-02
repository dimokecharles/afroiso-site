@php $latest = $item['latest']; @endphp
<li>
    @php $itemLocked = isset($lockedItems) && $lockedItems($item['assignment']); @endphp
    <a @if (! $itemLocked) href="{{ route('student.assignment', $item['assignment']) }}" @else aria-disabled="true" @endif @class(['is-locked' => $itemLocked, 'is-done' => $latest && $latest->passed(), 'is-quiz'])>
        <i class="fa-solid {{ $itemLocked ? 'fa-lock' : ($latest && $latest->passed() ? 'fa-circle-check' : 'fa-file-arrow-up') }}" aria-hidden="true"></i>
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
