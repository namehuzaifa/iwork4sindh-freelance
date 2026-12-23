@extends('layouts.app')
@section('title', 'Find Work')
@section('description', 'Browse freelance projects from clients in Pakistan and around the world.')
@php
  $me = auth()->user();
  $checked = fn (string $key, string $value) => in_array($value, $filters[$key], true);
  $groups = [
      'type' => ['Project type', config('marketplace.budget_types')],
      'level' => ['Experience level', config('marketplace.levels')],
      'duration' => ['Project length', config('marketplace.durations')],
  ];
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    @if (session('status'))<x-note icon="bi-info-circle">{{ session('status') }}</x-note>@endif
    <div class="fl-page-head"><div><h1>Find Work</h1><p>Freelance projects from clients in Pakistan and around the world.</p></div></div>
    <div class="fl-layout fl-layout--right">
    <form id="filters" action="{{ route('find-work') }}" data-live="results" autocomplete="off">
      @if ($hasMatches && $sort === 'recent')<input type="hidden" name="sort" value="recent">@endif
      <div class="fl-searchbar" role="search">
        <div class="input-icon"><i class="bi bi-search"></i><input class="input" name="q" type="search" value="{{ $filters['q'] }}" maxlength="100" placeholder="Search projects by title, skill or keyword" aria-label="Search projects"></div>
        <button class="btn btn-outline" type="button" data-filter-open aria-expanded="false" aria-controls="filterPanel"><i class="bi bi-sliders"></i>Filters <span class="fl-count" id="filterCount" data-live-part @if (! $active) hidden @endif>{{ count($active) }}</span></button>
        <button class="btn btn-primary" type="submit">Search</button>
      </div>
      <section class="card filters filters--panel fl-filter-card" id="filterPanel" aria-label="Filters">
        <div class="filters__head"><h2>Filters</h2><div class="row"><a class="btn btn-ghost btn-sm" href="{{ route('find-work') }}">Clear all</a><button class="btn btn-ghost btn-sm btn-icon filter-close" type="button" aria-label="Close filters" data-filter-close><i class="bi bi-x-lg"></i></button></div></div>
        <fieldset class="filter-group"><legend>Category</legend><div class="filter-group__scroll">
          <label class="check"><input type="radio" name="cat" value="" @checked(! $categories->contains('slug', $filters['cat']))> All categories</label>
          @foreach ($categories as $category)<label class="check"><input type="radio" name="cat" value="{{ $category->slug }}" @checked($filters['cat'] === $category->slug)> {{ $category->name }}</label>@endforeach
        </div></fieldset>
        @foreach ($groups as $key => [$label, $options])
          <fieldset class="filter-group"><legend>{{ $label }}</legend>
            @foreach ($options as $value => $text)<label class="check"><input type="checkbox" name="{{ $key }}[]" value="{{ $value }}" @checked($checked($key, $value))> {{ $text }}</label>@endforeach
          </fieldset>
          @if ($key === 'type')<fieldset class="filter-group"><legend>Budget <span class="help">(fixed price)</span></legend><x-band-filter name="budget" bands="budget_bands" :selected="$filters['budget']" /></fieldset>@endif
        @endforeach
        <fieldset class="filter-group"><legend>Client location</legend><select class="select" name="country" aria-label="Client country"><option value="">Any country</option>@foreach ($countries as $code => $name)<option value="{{ $code }}" @selected($filters['country'] === $code)>{{ $name }}</option>@endforeach</select></fieldset>
        <fieldset class="filter-group"><legend>Open to talent from</legend>
          @foreach (config('marketplace.talent_scopes') as $value => $text)<label class="check"><input type="checkbox" name="talent[]" value="{{ $value }}" @checked($checked('talent', $value))> {{ $text }}</label>@endforeach
        </fieldset>
        <div class="filters__done"><button class="btn btn-primary btn-block" type="submit">Show projects</button></div>
      </section>
        <div id="results">
          @if ($active)
            <div class="active-filters">
              @foreach ($active as $filter)<a class="chip" href="{{ $filter['url'] }}" aria-label="Remove filter: {{ $filter['label'] }}">{{ $filter['label'] }}<i class="bi bi-x-lg"></i></a>@endforeach
              <a class="btn btn-ghost btn-sm" href="{{ route('find-work') }}">Clear all</a>
            </div>
          @endif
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
      <div class="filters-scrim" data-filter-close hidden></div>
    </form>
    <aside class="fl-side">@include('projects._side')</aside>
    </div>
  </div>
</section>
@endsection
