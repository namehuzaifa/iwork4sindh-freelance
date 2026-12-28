@props(['rows', 'series', 'money' => false, 'first' => 'Day'])
{{-- Columns over time. $rows: [['label', 'short', 'values' => [one per series]], …]; $series: [[name, key], …], stacked, the first one at the bottom. --}}
@php
  $format = fn ($value) => $money ? \App\Support\Money::format(round($value), 'PKR') : number_format($value);
  // Axis: whole numbers in about four even steps
  $peak = max(1, collect($rows)->max(fn ($row) => array_sum($row['values'])));
  $power = 10 ** floor(log10(max($peak / 4, 1)));
  $step = max(1, (int) (collect([1, 2, 5, 10])->first(fn ($n) => $n * $power >= $peak / 4) * $power));
  $top = $step * (int) ceil($peak / $step);
  $tick = fn ($value) => $value >= 1000000 ? round($value / 1000000, 1).'M' : ($value >= 1000 ? round($value / 1000, 1).'k' : $value);
  $every = max(1, (int) ceil(count($rows) / 8));
  $empty = collect($rows)->every(fn ($row) => ! array_sum($row['values']));
@endphp
@if ($empty)<p class="chart-none"><i class="bi bi-bar-chart"></i>Nothing in this period yet.</p>@else
<div class="chart">
  @if (count($series) > 1)<div class="chart__legend">@foreach ($series as [$name, $key])<span><i class="chart__key chart__key--{{ $key }}"></i>{{ $name }}</span>@endforeach</div>@endif
  <div class="chart__area">
    <div class="chart__plot">
      @for ($line = $step; $line <= $top; $line += $step)<div class="chart__line" style="bottom:{{ 100 * $line / $top }}%"><span>{{ $tick($line) }}</span></div>@endfor
      @foreach ($rows as $row)
        @php $shown = collect($series)->map(fn ($s, $i) => [$s[0], $format($row['values'][$i]), $s[1]]); @endphp
        <div class="chart__col" tabindex="0" role="img" aria-label="{{ $row['label'] }}: {{ $shown->map(fn ($s) => "{$s[1]} {$s[0]}")->implode(', ') }}" data-label="{{ $row['label'] }}" data-values="{{ $shown->toJson() }}">
          @foreach (array_reverse($series, true) as $i => [$name, $key])@if ($row['values'][$i])<i class="chart__bar--{{ $key }}" style="height:{{ 100 * $row['values'][$i] / $top }}%"></i>@endif @endforeach
        </div>
      @endforeach
    </div>
    <div class="chart__x" aria-hidden="true">@foreach ($rows as $row)<span>{{ $loop->index % $every === 0 ? $row['short'] : '' }}</span>@endforeach</div>
  </div>
  <div class="chart__tip" hidden></div>
</div>
<details class="chart-table"><summary>Show as table</summary><div class="table-wrap"><table class="table"><thead><tr><th>{{ $first }}</th>@foreach ($series as [$name])<th class="num">{{ $name }}</th>@endforeach</tr></thead><tbody>
  @foreach (array_reverse($rows) as $row)<tr><td>{{ $row['label'] }}</td>@foreach ($row['values'] as $value)<td class="num">{{ $format($value) }}</td>@endforeach</tr>@endforeach
</tbody></table></div></details>
@endif
