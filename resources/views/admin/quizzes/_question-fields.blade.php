@php
    $question = $question ?? null;
    $existing = $question ? $question->options->values() : collect();
    $correctIndex = old('correct', $existing->search(fn ($option) => $option->is_correct));
    $prefix = $prefix ?? 'q';
@endphp
<div class="field">
    <label for="{{ $prefix }}-text">Question</label>
    <textarea id="{{ $prefix }}-text" name="text" rows="3" required>{{ old('text', $question?->text) }}</textarea>
</div>
<fieldset class="answers">
    <legend>Answers</legend>
    <p class="muted">Fill in two to six answers and select the one that is correct. Empty rows are ignored.</p>
    @for ($i = 0; $i < 6; $i++)
        <div class="answers__row">
            <input type="radio" name="correct" value="{{ $i }}" id="{{ $prefix }}-correct-{{ $i }}" @checked($correctIndex !== null && $correctIndex !== false && (int) $correctIndex === $i) aria-label="Answer {{ $i + 1 }} is correct">
            <input type="text" name="options[{{ $i }}]" value="{{ old('options.' . $i, $existing[$i]->text ?? '') }}" maxlength="1000" aria-label="Answer {{ $i + 1 }}" placeholder="Answer {{ $i + 1 }}{{ $i > 1 ? ' (optional)' : '' }}">
        </div>
    @endfor
</fieldset>
<div class="field">
    <label for="{{ $prefix }}-explanation">Explanation (optional)</label>
    <textarea id="{{ $prefix }}-explanation" name="explanation" rows="2">{{ old('explanation', $question?->explanation) }}</textarea>
    <small>Shown to the student after the quiz is marked, to explain the correct answer.</small>
</div>
