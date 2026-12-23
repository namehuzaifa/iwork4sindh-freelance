@props(['project'])
{{-- The package a project was ordered from, as it was on that day. --}}
@php
  $package = $project->package;
  $public = ! $project->isReserved() && ! $project->isHired(); // now open to all freelancers: whose service it was is not their business
  $live = $project->service?->isActive();
@endphp
<div class="fl-ordered">
  <div class="row-between"><div><span class="help">{{ $public ? 'What the work must include' : 'Ordered service' }}</span><strong class="break-anywhere">@if ($public){{ $package['description'] }}@elseif ($live)<a href="{{ $project->service->url }}">{{ $package['service'] }}</a>@else{{ $package['service'] }}@endif</strong></div>
    @unless ($public)<div class="text-right"><span class="help">{{ $package['name'] }} package</span><b class="fl-amount">{{ \App\Support\Money::format($package['price'], $package['currency']) }}</b></div>@endunless</div>
  @unless ($public)<p class="mb-0">{{ $package['description'] }}</p>@endunless
  <x-package-details :package="$package" />
</div>
