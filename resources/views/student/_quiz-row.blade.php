<li>
    @php $itemLocked = isset($lockedItems) && $lockedItems($item['quiz']); @endphp
    <a @if (! $itemLocked) href="{{ route('student.quiz', $item['quiz']) }}" @else aria-disabled="true" @endif @class(['is-locked' => $itemLocked, 'is-done' => $item['standing']['passed'], 'is-quiz'])>
        <i class="fa-solid {{ $itemLocked ? 'fa-lock' : ($item['standing']['passed'] ? 'fa-circle-check' : 'fa-list-check') }}" aria-hidden="true"></i>
        <span>Quiz: {{ $item['quiz']->title }}</span>
        <small>
            @if ($item['standing']['passed'])
                Passed, {{ $item['standing']['best'] }}%
            @elseif ($item['standing']['attempts'] > 0)
                Best so far {{ $item['standing']['best'] }}%
            @else
                Pass mark {{ $item['quiz']->pass_mark }}%
            @endif
        </small>
    </a>
</li>
