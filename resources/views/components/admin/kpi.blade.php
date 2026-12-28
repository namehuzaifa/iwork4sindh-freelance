@props(['label', 'value', 'icon' => null, 'url' => null, 'now' => null, 'before' => null, 'period' => null, 'parts' => [], 'note' => null, 'tone' => null])
{{-- One number. $now and $before: the same number in this and the previous period, for the change; $parts: its course, as a small line. --}}
@php
  $change = $before === null ? null : ($before > 0 ? (int) round(100 * ($now - $before) / $before) : ($now > 0 ? 'new' : 0));
  $tag = $url ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($url) href="{{ $url }}" @endif {{ $attributes->class(['card', 'num', 'num--'.$tone => $tone]) }}>
  <span class="num__label">@if ($icon)<i class="bi {{ $icon }}"></i>@endif{{ $label }}</span>
  <strong>{{ $value }}</strong>
  @if ($change !== null)<span @class(['num__change', 'is-up' => $change === 'new' || $change > 0, 'is-down' => $change !== 'new' && $change < 0])>@if ($change === 'new')<i class="bi bi-arrow-up-right"></i>New @elseif ($change === 0)No change @else<i class="bi {{ $change > 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>{{ number_format(abs($change)) }}%@endif <em>vs previous {{ $period }}</em></span>@endif
  @if ($note)<span class="num__note">{{ $note }}</span>@endif
  @if (count($parts) > 1 && max($parts) > 0)
    @php $top = max($parts); $step = 100 / (count($parts) - 1); $points = collect($parts)->map(fn ($v, $i) => round($i * $step, 2).','.round(26 - 24 * $v / $top, 2))->implode(' '); @endphp
    <svg class="num__line" viewBox="0 0 100 28" preserveAspectRatio="none" aria-hidden="true"><polygon points="0,28 {{ $points }} 100,28" /><polyline points="{{ $points }}" /></svg>
  @endif
  {{ $slot }}
</{{ $tag }}>
