@props(['counts', 'selected' => '', 'label' => 'Country', 'found', 'any' => 'Any country'])
{{-- Every country, those with results first and with their number. $counts: [code => number]; $found: the heading above them --}}
@php
  [$first, $others] = \App\Models\Country::options()->map(fn ($country) => $country['name'])->partition(fn ($name, $code) => ! empty($counts[$code]));
@endphp
<select {{ $attributes->class('select') }} id="countryFilter" name="country" aria-label="{{ $label }}" data-live-part>
  <option value="">{{ $any }}</option>
  @if ($first->isNotEmpty())<optgroup label="{{ $found }}">@foreach ($first as $code => $name)<option value="{{ $code }}" data-count="{{ number_format($counts[$code]) }}" @selected($selected === $code)>{{ $name }}</option>@endforeach</optgroup>@endif
  @if ($others->isNotEmpty())<optgroup label="Other countries">@foreach ($others as $code => $name)<option value="{{ $code }}" @selected($selected === $code)>{{ $name }}</option>@endforeach</optgroup>@endif
</select>
