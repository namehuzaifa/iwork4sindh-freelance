@extends('layouts.app')
@section('title', 'Your services')
@section('content')
<section class="fl-wrap">
  <div class="container">
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif
    <div class="fl-page-head"><div><h1>Your services</h1><p>Offer your work at a fixed price. Clients choose a package and order it from your profile.</p></div>
      @if ($services->isNotEmpty() && $services->count() < $limit)<a class="btn btn-primary btn-sm" href="{{ route('my-services.create') }}"><i class="bi bi-plus-lg"></i>Add a service</a>@endif
    </div>
    <div class="card card--flush">
      @forelse ($services as $service)
        <div class="fl-row fl-row--pic">
          <div class="fl-row__pic">@if ($service->cover_url)<img src="{{ $service->cover_url }}" alt="">@else<i class="bi {{ $service->category->icon }}"></i>@endif</div>
          <div class="break-anywhere"><h3><a href="{{ $service->url }}">{{ $service->title }}</a></h3>
            <div class="fl-row__meta"><span class="fl-status fl-status--{{ $service->status_class }}">{{ $service->status_label }}</span><span>{{ count($service->packages) > 1 ? count($service->packages).' packages, from' : 'One package,' }} <b class="fl-amount">{{ $service->price_from_label }}</b></span>
              @if ($service->reviews_count)<span><i class="bi bi-star-fill fl-star-gold"></i> {{ number_format($service->rating, 1) }} ({{ $service->reviews_count }})</span>@endif
              <span>{{ $service->orders_count }} {{ Str::plural('order', $service->orders_count) }} done</span></div>
            @if ($service->isRemoved())<p class="help mb-0 mt-2">Removed by our team. Reason: {{ $service->removed_reason }} <a href="{{ route('contact') }}">Contact us</a> if you think this is a mistake.</p>@endif
          </div>
          <div class="fl-row__actions">
            @unless ($service->isRemoved())
              <a class="btn btn-soft btn-sm" href="{{ route('my-services.edit', $service->id) }}">Edit</a>
              <form method="post" action="{{ route('my-services.toggle', $service->id) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">{{ $service->isActive() ? 'Pause' : 'Go live' }}</button></form>
            @endunless
            <form method="post" action="{{ route('my-services.destroy', $service->id) }}" data-confirm="Delete “{{ $service->title }}”? This cannot be undone. Orders you already have are not affected.">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" type="submit">Delete</button></form>
          </div>
        </div>
      @empty
        <x-empty icon="bi-box-seam" title="Offer your first service" text="For example “I will design a logo for your shop”, with a price, a delivery time and pictures of your work. Clients can order it without posting a project first."><a class="btn btn-primary" href="{{ route('my-services.create') }}"><i class="bi bi-plus-lg"></i>Add a service</a></x-empty>
      @endforelse
    </div>
  </div>
</section>
@endsection
