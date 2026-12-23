@props(['facts'])
{{-- What this site knows about a freelancer's work (App\Services\FreelancerFacts). Only what there is: no zeros. --}}
@php
  $items = array_filter([
      $facts['reviews'] ? ['bi-star-fill', number_format($facts['rating'], 1).' out of 5', $facts['reviews'].' '.Str::plural('review', $facts['reviews'])] : null,
      $facts['completed'] ? ['bi-briefcase', number_format($facts['completed']), Str::plural('Job', $facts['completed']).' completed'] : null,
      $facts['onTime'] !== null ? ['bi-clock-history', $facts['onTime'].'%', 'Work delivered on time'] : null,
      $facts['returning'] ? ['bi-arrow-repeat', number_format($facts['returning']), Str::plural('Client', $facts['returning']).' hired again'] : null,
  ]);
@endphp
@if ($items)
  <ul class="fl-proof">@foreach ($items as [$icon, $value, $label])<li><i class="bi {{ $icon }}"></i><div><strong>{{ $value }}</strong><span>{{ $label }}</span></div></li>@endforeach</ul>
@endif
