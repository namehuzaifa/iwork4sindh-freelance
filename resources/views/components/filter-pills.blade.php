@props(['name', 'options', 'selected' => [], 'one' => false, 'counts' => null, 'hints' => []])
{{-- Choices of a filter as buttons: [value => label]. "one" allows a single choice. counts: [value => number]; hints: [value => second line] --}}
<div class="fl-pills">
  @foreach ($options as $value => $text)
    <label class="fl-pill"><input type="{{ $one ? 'radio' : 'checkbox' }}" name="{{ $name }}{{ $one ? '' : '[]' }}" value="{{ $value }}" @checked(in_array((string) $value, (array) $selected, true))>
      <span>{{ $text }}@isset($hints[$value])<small>{{ $hints[$value] }}</small>@endisset @if ($counts !== null)<b id="n-{{ $name }}-{{ $value ?: 'all' }}" data-live-part>{{ number_format($counts[$value] ?? 0) }}</b>@endif</span></label>
  @endforeach
</div>
