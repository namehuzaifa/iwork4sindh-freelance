@props(['action', 'query' => '', 'placeholder', 'label', 'active' => [], 'total' => 0, 'noun'])
{{--
  Search bar with a "Filters" button, for a <form id="filters" data-live="results">. The groups (<x-filter-group>) go in
  the slot: a panel under the bar on large screens, a sheet from the side on small ones. The script is in js/app.js.
--}}
<div class="fl-searchbar" role="search">
  <div class="input-icon"><i class="bi bi-search"></i><input class="input" name="q" type="search" value="{{ $query }}" maxlength="100" placeholder="{{ $placeholder }}" aria-label="{{ $label }}"></div>
  <button class="btn btn-outline fl-filter-btn" type="button" data-filter-open aria-expanded="false" aria-controls="filterPanel"><i class="bi bi-sliders"></i>Filters <span class="fl-count" id="filterCount" data-live-part @if (! $active) hidden @endif>{{ count($active) }}</span><i class="bi bi-chevron-down fl-filter-btn__arrow"></i></button>
  <button class="btn btn-primary" type="submit">Search</button>
</div>
<section class="card filters filters--panel" id="filterPanel" aria-label="Filters">
  <div class="filters__head"><h2>Filters</h2><button class="btn btn-ghost btn-sm btn-icon filter-close" type="button" aria-label="Close filters" data-filter-close><i class="bi bi-x-lg"></i></button></div>
  <div class="filters__groups">{{ $slot }}</div>
  <div class="filters__done"><a class="btn btn-ghost" href="{{ $action }}">Clear all</a><button class="btn btn-primary" type="submit" id="filterDone" data-live-part>Show {{ number_format($total) }} {{ Str::plural($noun, $total) }}</button></div>
</section>
<div class="filters-scrim" data-filter-close hidden></div>
