@extends('layouts.app')
@section('title', 'Services')
@section('description', 'Ready-made services from freelancers in Pakistan and around the world, at a fixed price and with a delivery time.')
@php
  $me = auth('web')->user();
  $days = ['' => 'Any time'] + config('marketplace.delivery_times');
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    <div class="fl-page-head"><div><h1>Services</h1><p>A fixed price, a delivery time and no platform fee. Choose a package and tell the freelancer what you need.</p></div>
      @if ($me?->isFreelancer())<a class="btn btn-outline btn-sm" href="{{ route('freelancer.profile.edit') }}#sec-services"><i class="bi bi-box-seam"></i>Your services</a>@endif
    </div>
    <x-talent-tabs current="services" />
    <form id="filters" action="{{ route('services') }}" data-live="results" autocomplete="off">
      <x-filters :action="route('services')" :query="$filters['q']" placeholder="Search services, for example logo design" label="Search services" :active="$active" :total="$services->total()" noun="service">
        <x-filter-group title="Category" wide><x-filter-pills name="cat" one :options="$categoryNames" :selected="$categoryNames->has($filters['cat']) ? $filters['cat'] : ''" :counts="$found['cat']" /></x-filter-group>
        <x-filter-group title="Price" note="Rupees are approximate"><x-band-filter name="price" bands="service_bands" :selected="$filters['price']" /></x-filter-group>
        <x-filter-group title="Delivery"><x-filter-pills name="days" one :options="$days" :selected="$filters['days']" /></x-filter-group>
        <x-filter-group title="Freelancer’s country"><x-country-filter :counts="$found['country']" :selected="$filters['country']" found="Services found in" /></x-filter-group>
      </x-filters>
      <div id="results">
        <x-active-filters :active="$active" :clear="route('services')" />
        <div class="toolbar">
          <p class="toolbar__count" aria-live="polite"><strong>{{ number_format($services->total()) }}</strong> {{ Str::plural('service', $services->total()) }} found</p>
          <div class="toolbar__right"><label class="help" for="sSort">Sort by</label>
            <select class="select" id="sSort" name="sort">@foreach (\App\Services\ServiceSearch::SORTS as $value => $label)<option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>@endforeach</select></div>
        </div>
        @if ($services->isEmpty())
          <div class="card"><x-empty icon="bi-bag" title="No services found" :text="$active || $filters['q'] ? 'Try other words or clear the filters. You can also post a project and let freelancers come to you.' : 'Freelancers are adding their services. Until then, find a freelancer or post a project.'">
            @if ($active || $filters['q'])<a class="btn btn-outline btn-sm" href="{{ route('services') }}">Clear all filters</a>@else<a class="btn btn-outline btn-sm" href="{{ route('find-talent') }}">Find talent</a>@endif</x-empty></div>
        @else
          <div class="grid grid-4">@foreach ($services as $service)<x-service-card :service="$service" heading="h2" />@endforeach</div>
          {{ $services->links() }}
        @endif
      </div>
    </form>
  </div>
</section>
@endsection
