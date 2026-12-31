@extends('layouts.app')
@section('title', $user->display_name)
@section('description', \App\Support\RichText::excerpt($profile->about, 155))
@php
  \App\Support\Seo::with([
      'name' => $user->display_name, 'about' => \App\Support\RichText::excerpt($profile->about, 155), 'location' => $user->location, 'industry' => $profile->industry,
  ], $user->photo_url);
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    <div class="card mb-6"><div class="fl-profile-head">
      <x-avatar :user="$user" size="xl" />
      <div class="fl-profile-head__info"><h1>{{ $user->display_name }} <x-identity-badge :user="$user" /></h1><p class="fl-profile-head__title">{{ implode(' · ', array_filter([$profile->industry, $profile->company_size])) ?: ($profile->account_type === 'company' ? 'Company' : 'Individual client') }}</p>
        <ul class="fl-meta"><li><i class="bi bi-geo-alt"></i><span>{{ $user->location }}</span></li>@php [$rating, $reviewCount] = $user->ratingSummary(); @endphp @if ($reviewCount)<li><i class="bi bi-star-fill fl-star-gold"></i><span>{{ number_format($rating, 1) }} ({{ $reviewCount }} {{ Str::plural('review', $reviewCount) }})</span></li>@endif<li><i class="bi bi-calendar3"></i><span>Member since {{ $user->created_at->format('M Y') }}</span></li>@if ($profile->website)<li><i class="bi bi-globe2"></i><a href="{{ $profile->website }}" target="_blank" rel="noopener noreferrer nofollow">{{ parse_url($profile->website, PHP_URL_HOST) }}</a></li>@endif</ul></div>
      @if ($own)<div class="job-hero__actions"><a class="btn btn-outline" href="{{ route('client.profile.edit') }}"><i class="bi bi-pencil"></i>Edit profile</a><a class="btn btn-primary" href="{{ route('post-project') }}"><i class="bi bi-plus-lg"></i>Post a project</a></div>@endif
    </div></div>
    <div class="fl-layout fl-layout--right">
      <div class="stack">
        <div class="card prose"><h2>About</h2><x-rich :value="$profile->about" /></div>
        @if ($projects->isEmpty())
          <div class="card"><h2 class="card-title">Open projects</h2><x-empty icon="bi-megaphone" title="No open projects" text="Projects from this client will appear here." /></div>
        @else
          <div><h2 class="mb-4" style="font-size:var(--fs-xl)">Open projects ({{ $projects->total() }})</h2><div class="fl-feed">@foreach ($projects as $project)<x-project-card :project="$project" />@endforeach</div>{{ $projects->links() }}</div>
        @endif
        <div class="card"><h2 class="card-title">Reviews from freelancers</h2><x-review-list :reviews="$reviews" empty="Reviews from freelancers appear here when contracts end." /></div>
      </div>
      <aside class="fl-side"><div class="card"><h2 class="card-title tag-title">About the client</h2><x-client-facts :client="$user" /></div><div class="card"><h2 class="card-title tag-title">Contact person</h2><ul class="fl-qa"><li><i class="bi bi-person"></i>{{ $profile->contact_name ?: $user->full_name }}</li>@if ($profile->contact_role)<li><i class="bi bi-briefcase"></i>{{ $profile->contact_role }}</li>@endif</ul></div></aside>
    </div>
  </div>
</section>
@endsection
