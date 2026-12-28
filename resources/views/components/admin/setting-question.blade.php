@props(['key', 'index', 'q', 'a', 'new' => false])
<details class="set-faq__row" @if ($new) open @endif>
  <summary><i class="bi bi-chevron-right"></i><span data-faq-title>{{ $q ?: 'New question' }}</span>
    <span class="set-faq__tools"><button class="btn btn-ghost btn-sm btn-icon" type="button" data-faq-up aria-label="Move up"><i class="bi bi-arrow-up"></i></button><button class="btn btn-ghost btn-sm btn-icon" type="button" data-faq-down aria-label="Move down"><i class="bi bi-arrow-down"></i></button><button class="btn btn-ghost btn-sm btn-icon" type="button" data-faq-remove aria-label="Delete"><i class="bi bi-trash"></i></button></span></summary>
  <div class="field"><label class="label">Question<input class="input" name="{{ $key }}[{{ $index }}][q]" value="{{ $q }}" maxlength="200"></label></div>
  <div class="field"><span class="label">Answer</span><textarea class="textarea" name="{{ $key }}[{{ $index }}][a]" rows="4" aria-label="Answer" data-editor>{{ $a }}</textarea></div>
</details>
