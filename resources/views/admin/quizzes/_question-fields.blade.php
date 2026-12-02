@php
    $question = $question ?? null;
    $prefix = $prefix ?? 'q';
    $type = old('type', $question?->type ?? 'choice');
    $existing = $question && $question->type === 'choice' ? $question->options->values() : collect();
    $correctIndex = old('correct', $existing->search(fn ($option) => $option->is_correct));
    $truth = old('truth', $question && $question->type === 'truefalse' ? ($question->options->firstWhere('is_correct', true)?->text === 'True' ? 'true' : 'false') : null);
@endphp
<div class="form__row">
    <div class="field">
        <label for="{{ $prefix }}-type">Type of question</label>
        <select id="{{ $prefix }}-type" name="type" data-question-type>
            @foreach (\App\Models\Question::TYPES as $key => $label)
                <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="{{ $prefix }}-marks">Marks</label>
        <input id="{{ $prefix }}-marks" name="marks" type="number" min="1" max="100" value="{{ old('marks', $question?->marks ?? 1) }}" required>
    </div>
</div>
<div class="field">
    <label for="{{ $prefix }}-text">Question</label>
    <textarea id="{{ $prefix }}-text" name="text" rows="3" required>{{ old('text', $question?->text) }}</textarea>
    <small>For a fill-in-the-blank question, show the gap with a line, for example: The standard for quality management systems is ISO ____.</small>
</div>
<fieldset class="answers" data-for-type="choice">
    <legend>Answers (multiple choice)</legend>
    <p class="muted">Fill in two to six answers and select the one that is correct. Empty rows are ignored.</p>
    @for ($i = 0; $i < 6; $i++)
        <div class="answers__row">
            <input type="radio" name="correct" value="{{ $i }}" id="{{ $prefix }}-correct-{{ $i }}" @checked($correctIndex !== null && $correctIndex !== false && (int) $correctIndex === $i) aria-label="Answer {{ $i + 1 }} is correct">
            <input type="text" name="options[{{ $i }}]" value="{{ old('options.' . $i, $existing[$i]->text ?? '') }}" maxlength="1000" aria-label="Answer {{ $i + 1 }}" placeholder="Answer {{ $i + 1 }}{{ $i > 1 ? ' (optional)' : '' }}">
        </div>
    @endfor
</fieldset>
<fieldset class="answers" data-for-type="truefalse">
    <legend>Correct answer (true or false)</legend>
    <label class="check"><input type="radio" name="truth" value="true" @checked($truth === 'true')> The statement is true</label>
    <label class="check"><input type="radio" name="truth" value="false" @checked($truth === 'false')> The statement is false</label>
</fieldset>
<fieldset class="answers" data-for-type="blank">
    <legend>Accepted answers (fill in the blank)</legend>
    <div class="field" style="margin: 0">
        <label for="{{ $prefix }}-accepted">Accepted answers</label>
        <input id="{{ $prefix }}-accepted" name="accepted" type="text" maxlength="1000" value="{{ old('accepted', $question?->accepted) }}" placeholder="9001 | ISO 9001">
        <small>Separate different accepted answers with a | character. Capital letters, extra spaces and a final full stop are ignored when marking.</small>
    </div>
</fieldset>
<div class="field">
    <label for="{{ $prefix }}-explanation">Explanation (optional)</label>
    <textarea id="{{ $prefix }}-explanation" name="explanation" rows="2">{{ old('explanation', $question?->explanation) }}</textarea>
    <small>Shown to the student after they pass the quiz, to explain the correct answer.</small>
</div>
<script>
    // Show only the answer box that belongs to the chosen type of question.
    (function () {
        var select = document.getElementById(@json($prefix . '-type'));
        var form = select.closest('form');
        var update = function () {
            form.querySelectorAll('[data-for-type]').forEach(function (box) { box.hidden = box.getAttribute('data-for-type') !== select.value; });
        };
        select.addEventListener('change', update);
        update();
    })();
</script>
