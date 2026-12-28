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
    @if (site('services_page'))<x-talent-tabs current="find-talent" />@endif
    <form id="filters" action="{{ route('find-talent') }}" data-live="results" autocomplete="off">
      <x-filters :action="route('find-talent')" :query="$filters['q']" placeholder="Search by skill, title, name or city" label="Search freelancers" :active="$active" :total="$profiles->total()" noun="freelancer">
        <x-filter-group title="Category" wide><x-filter-pills name="cat" one :options="$categoryNames" :selected="$categoryNames->has($filters['cat']) ? $filters['cat'] : ''" :counts="$found['cat']" /></x-filter-group>
        <x-filter-group title="Rating by clients"><x-filter-pills name="rating" one :options="['' => 'Any rating'] + config('marketplace.rating_filter')" :selected="$filters['rating']" /></x-filter-group>
        <x-filter-group title="Hourly rate" note="Rupees are approximate"><x-band-filter name="rate" bands="rate_bands" :selected="$filters['rate']" per="/hr" /></x-filter-group>
        <x-filter-group title="Experience level"><x-filter-pills name="level" :options="config('marketplace.levels')" :selected="$filters['level']" /></x-filter-group>
        <x-filter-group title="Location"><x-country-filter :counts="$found['country']" :selected="$filters['country']" found="Freelancers found in" /></x-filter-group>
        <x-filter-group title="Availability"><div class="fl-pills"><label class="fl-pill"><input type="checkbox" name="available" value="1" @checked($filters['available'])><span>Available now</span></label></div></x-filter-group>
      </x-filters>
      <div id="results">
        <x-active-filters :active="$active" :clear="route('find-talent')" />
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
    </form>
  </div>
</section>
@endsection
