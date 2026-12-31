@props(['client'])
{{-- A client's track record on this site, for freelancers deciding whether to apply. --}}
@php
  $facts = app(\App\Services\ClientFacts::class)->for($client);
  $company = $client->clientProfile;
  $number = fn (int $count, string $word) => number_format($count).' '.Str::plural($word, $count);
@endphp
<ul class="fl-trust">
  <li>
    @if ($facts['reviews'])<x-stars :rating="$facts['rating']" /><span><b>{{ number_format($facts['rating'], 1) }}</b> from {{ $number($facts['reviews'], 'review') }}</span>
    @else<i class="bi bi-star"></i><span>No reviews yet</span>@endif
  </li>
  <li><i class="bi bi-patch-check-fill text-primary"></i><span>Email address verified</span></li>
  @if ($facts['verified'])<li><i class="bi bi-patch-check-fill text-primary"></i><span>Identity verified</span></li>@endif
</ul>
<dl class="fl-facts-list">
  <div><dt>{{ $client->location ?: 'Location not given' }}</dt>@if ($facts['localTime'])<dd>{{ $facts['localTime'] }} local time</dd>@endif</div>
  <div><dt>{{ $number($facts['posted'], 'project') }} posted</dt><dd>@if ($facts['hires']){{ $facts['hireRate'] }}% hire rate, @endif{{ number_format($facts['open']) }} open now</dd></div>
  <div><dt>{{ $facts['hires'] ? $number($facts['hires'], 'hire') : 'No hires yet' }}</dt>@if ($facts['hires'])<dd>{{ number_format($facts['active']) }} active</dd>@endif</div>
  @if ($facts['approved'])<div><dt>{{ $facts['approved'] }}</dt><dd>of approved work</dd></div>@endif
  @if ($company?->industry)<div><dt>{{ $company->industry }}</dt><dd>Industry</dd></div>@endif
  @if ($company?->company_size)<div><dt>{{ $company->company_size }}</dt><dd>Company size</dd></div>@endif
</dl>
<p class="help mb-0 mt-4">Member since {{ $client->created_at->format('j M Y') }}</p>
