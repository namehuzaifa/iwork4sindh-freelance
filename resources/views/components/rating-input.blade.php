@props(['name' => 'rating', 'value' => 0, 'label' => 'Overall rating'])
{{-- Five star buttons that fill a hidden input. No star is chosen beforehand, so every rating is the person's own. Behaviour: [data-rating] in app.js --}}
@php $value = (int) old($name, $value); @endphp
<div class="field"><span class="label" id="{{ $attributes->get('id', $name) }}Label">{{ $label }} <span class="req">*</span></span>
  <div class="fl-rate" data-rating role="radiogroup" aria-labelledby="{{ $attributes->get('id', $name) }}Label">
    @for ($i = 1; $i <= 5; $i++)<button type="button" role="radio" data-r="{{ $i }}" aria-checked="{{ $i === $value ? 'true' : 'false' }}" aria-label="{{ $i }} {{ $i === 1 ? 'star' : 'stars' }}" @class(['is-on' => $i <= $value])><i class="bi bi-star-fill"></i></button>@endfor
    <input type="hidden" name="{{ $name }}" value="{{ $value ?: '' }}" data-required="Please choose a rating from 1 to 5 stars.">
  </div>
</div>
