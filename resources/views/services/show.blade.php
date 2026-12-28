@extends('layouts.app')
@section('title', $service->title)
@section('description', \App\Support\RichText::excerpt($service->description, 155))
@use('App\Models\Service')
@php
  \App\Support\Seo::with([
      'title' => $service->title, 'about' => \App\Support\RichText::excerpt($service->description, 155), 'name' => $seller->full_name,
      'price' => $service->price_from_label, 'category' => $service->category->name,
  ], $service->cover_url);
  $me = auth('web')->user();
  $away = $profile->isAway();
  $packages = $service->packages;
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('find-talent') }}">Find Talent</a><i class="bi bi-chevron-right"></i><a href="{{ $seller->profile_url }}">{{ $seller->full_name }}</a><i class="bi bi-chevron-right"></i><span aria-current="page">{{ Str::limit($service->title, 50) }}</span></nav>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif
    @if ($own)
      <div class="note mb-6"><i class="bi bi-eye"></i><div>
        @if ($service->isRemoved())<strong>Only you can see this service.</strong> Our team removed it. Reason: {{ $service->removed_reason }}
        @elseif (! $service->isActive())<strong>This service is paused.</strong> Only you can see it. <a href="{{ route('freelancer.profile.edit') }}#sec-services">Your services</a>
        @else This is how clients see your service. <a href="{{ route('my-services.edit', $service->id) }}">Edit service</a> · <a href="{{ route('freelancer.profile.edit') }}#sec-services">Your services</a>@endif
      </div></div>
    @endif
    <div class="fl-svc">
      <div class="fl-svc__top">
        <h1 class="break-anywhere">{{ $service->title }}</h1>
        <div class="fl-svc__by">
          <a class="fl-mini" href="{{ $seller->profile_url }}"><x-avatar :user="$seller" /><div><strong>{{ $seller->full_name }}</strong><small>{{ $profile->title }}</small></div></a>
          <x-freelancer-badge :profile="$profile" /><x-freelancer-stats :profile="$profile" :rate="false" />
        </div>
        @if ($images = $service->image_urls)
          <div class="fl-gallery" data-gallery>
            <a class="fl-gallery__main" href="{{ $images[0] }}" target="_blank" rel="noopener" aria-label="Open the picture"><img src="{{ $images[0] }}" alt="{{ $service->title }}"></a>
            @if (count($images) > 1)<div class="fl-gallery__list">@foreach ($images as $image)<button type="button" data-picture="{{ $image }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-label="Picture {{ $loop->iteration }} of {{ count($images) }}"><img src="{{ $image }}" alt="" loading="lazy"></button>@endforeach</div>@endif
          </div>
        @endif
      </div>
      <aside class="fl-svc__side">
        <div class="card fl-pack" id="packages" data-tabset>
          @if (count($packages) > 1)
            <div class="fl-pack__tabs" role="tablist" aria-label="Packages">
              @foreach ($packages as $i => $package)<button type="button" role="tab" data-tab="p{{ $i }}" @class(['is-active' => $i === 0]) aria-selected="{{ $i === 0 ? 'true' : 'false' }}">{{ $package['name'] }}</button>@endforeach
            </div>
          @endif
          @foreach ($packages as $i => $package)
            <div class="fl-pack__body" data-panel="p{{ $i }}" @if ($i) hidden @endif>
              <div class="row-between"><strong class="fl-pack__name">{{ $package['name'] }}</strong><span class="fl-amount fl-amount--lg">{{ $service->priceOf($package) }}</span></div>
              <p>{{ $package['description'] }}</p>
              <x-package-details :package="$package" :all="$service->features" />
              @if ($own)
                @unless ($service->isRemoved())<a class="btn btn-outline btn-lg btn-block" href="{{ route('my-services.edit', $service->id) }}"><i class="bi bi-pencil"></i>Edit service</a>@endunless
              @elseif ($away)
                <button class="btn btn-ghost btn-lg btn-block" type="button" disabled><i class="bi bi-moon"></i>{{ $profile->availability_label }}</button>
              @elseif (! $me || $me->isClient())
                <a class="btn btn-primary btn-lg btn-block" href="{{ route('services.order', [$service->slug, 'package' => $i]) }}">Continue ({{ $service->priceOf($package) }}) <i class="bi bi-arrow-right"></i></a>
              @endif
            </div>
          @endforeach
          @if ($me?->isFreelancer() && ! $own)<div class="note"><i class="bi bi-info-circle"></i><div>You’re signed in as a freelancer. Only client accounts can order.</div></div>@endif
          <p class="fl-nofee"><i class="bi bi-shield-check"></i><span><b>No platform fee.</b> The price you agree on is all you pay. Nothing is paid when you order.</span></p>
        </div>
      </aside>
      <div class="fl-svc__rest stack">
        <div class="card prose"><h2>About this service</h2><x-rich :value="$service->description" data-more="420" />
          <div class="fl-skills mt-6">@foreach ($service->skills as $skill)<a class="chip chip--sm" href="{{ route('find-talent', ['q' => $skill]) }}">{{ $skill }}</a>@endforeach</div>
        </div>
        @if (count($packages) > 1)
          <div class="card"><h2 class="card-title">Compare packages</h2>
            <div class="table-wrap"><table class="fl-compare">
              <thead><tr><td></td>@foreach ($packages as $package)<th scope="col">{{ $package['name'] }}<b>{{ $service->priceOf($package) }}</b></th>@endforeach</tr></thead>
              <tbody>
                <tr><th scope="row">Delivery</th>@foreach ($packages as $package)<td>{{ Service::daysLabel($package['days']) }}</td>@endforeach</tr>
                <tr><th scope="row">Revisions</th>@foreach ($packages as $package)<td>{{ $package['revisions'] ?? 'Unlimited' }}</td>@endforeach</tr>
                @foreach ($service->features ?? [] as $feature)
                  <tr><th scope="row">{{ $feature }}</th>@foreach ($packages as $package)<td>@if (in_array($feature, $package['features'], true))<i class="bi bi-check-lg is-yes" role="img" aria-label="Included"></i>@else<i class="bi bi-dash" role="img" aria-label="Not included"></i>@endif</td>@endforeach</tr>
                @endforeach
              </tbody>
            </table></div>
          </div>
        @endif
        <div class="card"><h2 class="card-title">About {{ $seller->first_name }}</h2>
          <div class="fl-seller">
            <x-avatar :user="$seller" size="lg" />
            <div><a href="{{ $seller->profile_url }}"><strong>{{ $seller->full_name }}</strong></a><p class="mb-0">{{ $profile->title }}</p>
              <ul class="fl-meta"><li><i class="bi bi-geo-alt"></i><span>{{ $seller->location }}</span></li><li><i class="bi bi-bar-chart"></i><span>{{ $profile->level_label }}</span></li>@if ($profile->local_time)<li><i class="bi bi-globe2"></i><span>Local time {{ $profile->local_time }}</span></li>@endif<li><i class="bi bi-calendar3"></i><span>Member since {{ $seller->created_at->format('M Y') }}</span></li></ul></div>
          </div>
          <x-freelancer-proof :facts="$facts" />
          <p class="mb-0 mt-4">{{ \App\Support\RichText::excerpt($profile->overview, 320) }}</p>
          <a class="btn btn-outline btn-sm mt-4" href="{{ $seller->profile_url }}">View full profile</a>
        </div>
        @if ($service->faqs)
          <div><h2 class="fl-h2">Questions and answers</h2><div class="accordion">
            @foreach ($service->faqs as $faq)<details class="acc"><summary>{{ $faq['question'] }}</summary><div class="acc__body"><x-rich :value="$faq['answer']" /></div></details>@endforeach
          </div></div>
        @endif
        @if ($reviews->isNotEmpty())<div class="card" id="reviews"><h2 class="card-title">What clients say about this service <span class="text-muted">({{ $service->reviews_count }})</span></h2><x-review-list :reviews="$reviews" empty="" /></div>@endif
        <div class="card"><x-copy-link label="Link to this service" :url="$service->url" />
          @unless ($own)<a class="fl-work__report" href="{{ route('contact', ['subject' => 'Report a service', 'about' => $service->url]) }}"><i class="bi bi-flag"></i>Report this service</a>@endunless</div>
      </div>
    </div>
    @if ($more->isNotEmpty())
      <h2 class="fl-h2 mt-8">More from {{ $seller->first_name }}</h2>
      <div class="grid grid-4">@foreach ($more as $item)<x-service-card :service="$item" :seller="false" />@endforeach</div>
    @endif
  </div>
</section>
@if (! $own && ! $away && (! $me || $me->isClient()))
  <div class="fl-cta-bar"><div><small>{{ count($packages) > 1 ? 'From' : 'Fixed price' }}</small><strong>{{ $service->price_from_label }}</strong></div><a class="btn btn-primary" href="#packages">See {{ count($packages) > 1 ? 'packages' : 'the package' }}</a></div>
@endif
@endsection
