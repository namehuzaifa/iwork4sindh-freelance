@props(['service', 'heading' => 'h3', 'seller' => true])
{{-- Load lists withStats() and with(Service::CARD). seller=false: on the freelancer's own profile. --}}
@php $user = $service->user; @endphp
<article class="fl-scard reveal">
  <div class="fl-scard__img">@if ($service->cover_url)<img src="{{ $service->cover_url }}" alt="" loading="lazy">@else<i class="bi {{ $service->category->icon }}"></i>@endif</div>
  <div class="fl-scard__body">
    @if ($seller)<div class="fl-scard__by"><x-avatar :user="$user" size="sm" /><span>{{ $user->full_name }}</span>@if ($user->isOnline())<span class="fl-online" title="Online now" aria-label="Online now"></span>@endif</div>@endif
    <{{ $heading }} class="fl-scard__title"><a href="{{ $service->url }}">{{ $service->title }}</a></{{ $heading }}>
    <ul class="fl-nums">
      @if ($service->reviews_count)<li aria-label="Rated {{ number_format($service->rating, 1) }} out of 5"><i class="bi bi-star-fill fl-star-gold"></i><b>{{ number_format($service->rating, 1) }}</b> ({{ number_format($service->reviews_count) }})</li>@endif
      @if ($service->orders_count)<li><i class="bi bi-bag-check"></i>{{ number_format($service->orders_count) }} {{ Str::plural('order', $service->orders_count) }} done</li>@endif
      <li><i class="bi bi-clock"></i>{{ count($service->packages) > 1 ? 'From ' : '' }}{{ \App\Models\Service::daysLabel($service->days_from) }}</li>
    </ul>
  </div>
  <div class="fl-scard__foot"><span>{{ count($service->packages) > 1 ? 'From' : 'Fixed price' }}</span><strong>{{ $service->price_from_label }}</strong></div>
</article>
