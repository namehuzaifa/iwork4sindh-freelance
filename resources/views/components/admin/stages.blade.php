@props(['stages', 'title', 'unit' => 'milestone'])
{{-- Money by how far the work is: one bar, and under it one box per stage with a single amount in rupees.
     $stages: [[key (colour), label, what it means, ['amounts' => [currency => amount], 'count' => ?int], address or null, chosen?], …] --}}
@use('App\Support\Money')
@php
  $value = fn (array $amounts) => collect($amounts)->map(fn ($amount, $currency) => Money::convert($amount, $currency, 'PKR'))->sum();
  $values = array_map(fn ($stage) => $value($stage[3]['amounts']), $stages);
  $all = array_sum($values);
  $rates = Money::rates(collect($stages)->flatMap(fn ($stage) => array_keys(array_filter($stage[3]['amounts']))));
@endphp
<section class="card stages" aria-label="{{ $title }}">
  @if (count($stages) > 1)
    <p class="stages__all">{{ $title }} <b>{{ Money::format(round($all), 'PKR') }}</b></p>
    <div class="stages__bar" aria-hidden="true">@foreach ($stages as $i => [$key, $label])@if ($values[$i] > 0)<i class="stage-{{ $key }}" style="flex-grow:{{ round(100 * $values[$i] / $all, 2) }}" title="{{ $label }}: {{ Money::format(round($values[$i]), 'PKR') }} ({{ round(100 * $values[$i] / $all) }}%)"></i>@endif @endforeach</div>
  @endif
  <div class="stages__list">
    @foreach ($stages as $i => [$key, $label, $text, $sum, $url, $chosen])
      <{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @endif @class(['stage', 'is-active' => $chosen]) @if ($chosen) aria-current="true" @endif>
        <span class="stage__label"><i class="stage-{{ $key }}"></i>{{ $label }}</span>
        <strong>{{ Money::format(round($values[$i]), 'PKR') }}</strong>
        @if ($parts = Money::parts($sum['amounts']))<span class="stage__parts">{{ $parts }}</span>@endif
        <span class="stage__text">@if ($values[$i] > 0){{ isset($sum['count']) ? number_format($sum['count']).' '.Str::plural($unit, $sum['count']).'. ' : '' }}{{ $text }}@else Nothing right now.@endif</span>
      </{{ $url ? 'a' : 'div' }}>
    @endforeach
  </div>
  @if ($rates)<p class="stages__rate"><i class="bi bi-info-circle"></i>Foreign amounts are counted in rupees: {{ $rates }}.@if (auth('admin')->user()->isSuper()) <a href="{{ route('admin.settings', 'marketplace') }}">Change the rate</a>@endif</p>@endif
</section>
