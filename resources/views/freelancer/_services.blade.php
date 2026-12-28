{{-- "Services" in Edit profile. They are saved on their own page (services/form), not in the pop-up of the other sections. --}}
<div class="card fl-edit" id="sec-services">
  <div class="fl-edit__head"><h2><i class="bi bi-box-seam text-primary"></i>Services</h2>
    @if ($services->isNotEmpty() && $services->count() < $limit)<a class="fl-edit__btn" href="{{ route('my-services.create') }}" aria-label="Add a service"><i class="bi bi-plus-lg"></i></a>@endif
  </div>
  @if ($flash = session('service_status') ?? session('error'))<x-note :icon="session('error') ? 'bi-exclamation-circle' : 'bi-check-circle'" :warn="(bool) session('error')">{{ $flash }}</x-note>@endif
  @forelse ($services as $service)
    <div class="fl-row fl-row--pic">
      <div class="fl-row__pic">@if ($service->cover_url)<img src="{{ $service->cover_url }}" alt="">@else<i class="bi {{ $service->category->icon }}"></i>@endif</div>
      <div class="break-anywhere"><h3><a href="{{ $service->url }}">{{ $service->title }}</a></h3>
        <div class="fl-row__meta"><span class="fl-status fl-status--{{ $service->status_class }}">{{ $service->status_label }}</span><span>{{ count($service->packages) > 1 ? count($service->packages).' packages, from' : 'One package,' }} <b class="fl-amount">{{ $service->price_from_label }}</b></span>
          @if ($service->reviews_count)<span><i class="bi bi-star-fill fl-star-gold"></i> {{ number_format($service->rating, 1) }} ({{ $service->reviews_count }})</span>@endif
          @if ($service->orders_count)<span>{{ $service->orders_count }} {{ Str::plural('order', $service->orders_count) }} done</span>@endif</div>
        @if ($service->isRemoved())<p class="help mb-0 mt-2">Removed by our team. Reason: {{ $service->removed_reason }} <a href="{{ route('contact') }}">Contact us</a> if you think this is a mistake.</p>@endif
      </div>
      <div class="fl-row__actions">
        @unless ($service->isRemoved())
          <a class="btn btn-soft btn-sm" href="{{ route('my-services.edit', $service->id) }}">Edit</a>
          <form method="post" action="{{ route('my-services.toggle', $service->id) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">{{ $service->isActive() ? 'Pause' : 'Go live' }}</button></form>
        @endunless
        <form method="post" action="{{ route('my-services.destroy', $service->id) }}" data-confirm="Delete “{{ $service->title }}”? This cannot be undone. Orders you already have are not affected.">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="Delete {{ $service->title }}" title="Delete"><i class="bi bi-trash3"></i></button></form>
      </div>
    </div>
  @empty
    <x-empty icon="bi-box-seam" title="Offer your first service" text="For example “I will design a logo for your shop”, with a price, a delivery time and pictures of your work. Clients order it from your profile, without posting a project."><a class="btn btn-primary btn-sm" href="{{ route('my-services.create') }}"><i class="bi bi-plus-lg"></i>Add a service</a></x-empty>
  @endforelse
</div>
