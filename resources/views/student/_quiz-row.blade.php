<li>
    <a href="{{ route('student.quiz', $item['quiz']) }}" @class(['is-done' => $item['standing']['passed'], 'is-quiz'])>
        <i class="fa-solid {{ $item['standing']['passed'] ? 'fa-circle-check' : 'fa-list-check' }}" aria-hidden="true"></i>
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
