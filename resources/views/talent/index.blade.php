@extends('layouts.app')
@section('title', 'Find Talent')
@section('description', 'Find and invite freelancers from Pakistan and around the world.')
@php
  $me = auth()->user();
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    <div class="fl-page-head"><div><h1>Find Talent</h1><p>Freelancers from Pakistan and around the world.</p></div>
      @unless ($me?->isFreelancer())<a class="btn btn-outline btn-sm" href="{{ $me ? route('post-project') : route('signup', ['role' => 'client']) }}"><i class="bi bi-plus-lg"></i>Post a project</a>@endunless
    </div>
    <form id="filters" action="{{ route('find-talent') }}" data-live="results" autocomplete="off">
      <div class="fl-searchbar" role="search">
        <div class="input-icon"><i class="bi bi-search"></i><input class="input" name="q" type="search" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search by skill, title, name or city" aria-label="Search freelancers"></div>
        <button class="btn btn-outline" type="button" data-filter-open aria-expanded="false" aria-controls="filterPanel"><i class="bi bi-sliders"></i>Filters <span class="fl-count" id="filterCount" data-live-part @if (! $active) hidden @endif>{{ count($active) }}</span></button>
        <button class="btn btn-primary" type="submit">Search</button>
      </div>
      <section class="card filters filters--panel fl-filter-card" id="filterPanel" aria-label="Filters">
        <div class="filters__head"><h2>Filters</h2><div class="row"><a class="btn btn-ghost btn-sm" href="{{ route('find-talent') }}">Clear all</a><button class="btn btn-ghost btn-sm btn-icon filter-close" type="button" aria-label="Close filters" data-filter-close><i class="bi bi-x-lg"></i></button></div></div>
        <fieldset class="filter-group"><legend>Category</legend><div class="filter-group__scroll">
          <label class="check"><input type="radio" name="cat" value="" @checked(! $categories->contains('slug', $filters['cat']))> All categories</label>
          @foreach ($categories as $category)<label class="check"><input type="radio" name="cat" value="{{ $category->slug }}" @checked($filters['cat'] === $category->slug)> {{ $category->name }}</label>@endforeach
        </div></fieldset>
        <fieldset class="filter-group"><legend>Hourly rate</legend><x-band-filter name="rate" bands="rate_bands" :selected="$filters['rate']" per="/hr" /></fieldset>
        <fieldset class="filter-group"><legend>Experience</legend>
          @foreach (config('marketplace.levels') as $value => $text)<label class="check"><input type="checkbox" name="level[]" value="{{ $value }}" @checked(in_array($value, $filters['level'], true))> {{ $text }}</label>@endforeach
        </fieldset>
        <fieldset class="filter-group"><legend>Location</legend><select class="select" name="country" aria-label="Country"><option value="">Any country</option>@foreach ($countries as $code => $name)<option value="{{ $code }}" @selected($filters['country'] === $code)>{{ $name }}</option>@endforeach</select></fieldset>
        <fieldset class="filter-group"><legend>Availability</legend><label class="check"><input type="checkbox" name="available" value="1" @checked($filters['available'])> Available now</label></fieldset>
        <div class="filters__done"><button class="btn btn-primary btn-block" type="submit">Show freelancers</button></div>
      </section>
      <div id="results">
        @if ($active)
          <div class="active-filters">
            @foreach ($active as $filter)<a class="chip" href="{{ $filter['url'] }}" aria-label="Remove filter: {{ $filter['label'] }}">{{ $filter['label'] }}<i class="bi bi-x-lg"></i></a>@endforeach
            <a class="btn btn-ghost btn-sm" href="{{ route('find-talent') }}">Clear all</a>
          </div>
        @endif
        <div class="toolbar">
          <p class="toolbar__count" aria-live="polite"><strong>{{ number_format($profiles->total()) }}</strong> {{ Str::plural('freelancer', $profiles->total()) }} found</p>
          <div class="toolbar__right"><label class="help" for="tSort">Sort by</label>
            <select class="select" id="tSort" name="sort">@foreach (\App\Services\TalentSearch::SORTS as $value => $label)<option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>@endforeach</select></div>
        </div>
        @if ($profiles->isEmpty())
          <div class="card"><x-empty icon="bi-people" title="No freelancers found" text="Try another skill or clear the filters."><a class="btn btn-outline btn-sm" href="{{ route('find-talent') }}">Clear all filters</a></x-empty></div>
        @else
          <div class="grid grid-3">@foreach ($profiles as $profile)<x-freelancer-card :profile="$profile" heading="h2" />@endforeach</div>
          {{ $profiles->links() }}
        @endif
      </div>
      <div class="filters-scrim" data-filter-close hidden></div>
    </form>
  </div>
</section>
@endsection
