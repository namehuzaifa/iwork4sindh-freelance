@extends('layouts.app')
@section('title', 'Find Work')
@section('description', 'Browse freelance projects from clients in Pakistan and around the world.')
@php
  $me = auth()->user();
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    @if (session('status'))<x-note icon="bi-info-circle">{{ session('status') }}</x-note>@endif
    <div class="fl-page-head"><div><h1>Find Work</h1><p>Freelance projects from clients in Pakistan and around the world.</p></div></div>
    <div class="fl-layout fl-layout--right">
    <form id="filters" action="{{ route('find-work') }}" data-live="results" autocomplete="off">
      @if ($hasMatches && $sort === 'recent')<input type="hidden" name="sort" value="recent">@endif
      <x-filters :action="route('find-work')" :query="$filters['q']" placeholder="Search projects by title, skill or keyword" label="Search projects" :active="$active" :total="$projects->total()" noun="project">
        <x-filter-group title="Category" wide><x-filter-pills name="cat" one :options="$categoryNames" :selected="$categoryNames->has($filters['cat']) ? $filters['cat'] : ''" :counts="$found['cat']" /></x-filter-group>
        <x-filter-group title="Project type"><x-filter-pills name="type" :options="config('marketplace.budget_types')" :selected="$filters['type']" /></x-filter-group>
        <x-filter-group title="Experience level"><x-filter-pills name="level" :options="config('marketplace.levels')" :selected="$filters['level']" /></x-filter-group>
        <x-filter-group title="Budget" note="Fixed price, rupees are approximate"><x-band-filter name="budget" bands="budget_bands" :selected="$filters['budget']" /></x-filter-group>
        <x-filter-group title="Project length"><x-filter-pills name="duration" :options="config('marketplace.durations')" :selected="$filters['duration']" /></x-filter-group>
        <x-filter-group title="Client location"><x-country-filter :counts="$found['country']" :selected="$filters['country']" label="Client country" found="Projects found from" /></x-filter-group>
        @if (auth('web')->user()?->seesPakistanOnly())<x-filter-group title="Open to talent from"><x-filter-pills name="talent" :options="config('marketplace.talent_scopes')" :selected="$filters['talent']" /></x-filter-group>@endif
      </x-filters>
        <div id="results">
          <x-active-filters :active="$active" :clear="route('find-work')" />
          @if ($hasMatches)
            <nav class="fl-tabbar" aria-label="Order">
              @foreach (['best' => 'Best matches', 'recent' => 'Most recent'] as $value => $label)
                <a href="{{ request()->fullUrlWithQuery(['sort' => $value === 'best' ? null : $value, 'page' => null]) }}" @class(['is-active' => $sort === $value]) @if ($sort === $value) aria-current="page" @endif>{{ $label }}</a>
              @endforeach
              <a href="{{ route('saved') }}">Saved projects <span class="count">{{ $counts['saved'] }}</span></a>
            </nav>
          @endif
          <p class="toolbar__count" aria-live="polite"><strong>{{ number_format($projects->total()) }}</strong> {{ Str::plural('project', $projects->total()) }} found</p>
          @if ($projects->isEmpty())
            <div class="card mt-4"><x-empty icon="bi-search" title="No projects match your filters" text="Try removing a filter or searching another skill."><a class="btn btn-outline btn-sm" href="{{ route('find-work') }}">Clear all filters</a></x-empty></div>
          @else
            <div class="fl-feed mt-4">@foreach ($projects as $project)<x-project-card :project="$project" heading="h2" />@endforeach</div>
            {{ $projects->links() }}
          @endif
        </div>
    </form>
    <aside class="fl-side">@include('projects._side')</aside>
    </div>
  </div>
</section>
@endsection
