@props(['active', 'clear'])
{{-- The filters in use, each with a cross to remove it. $active comes from App\Support\ActiveFilters --}}
@if ($active)
  <div class="active-filters">
    @foreach ($active as $filter)<a class="chip" href="{{ $filter['url'] }}" aria-label="Remove filter: {{ $filter['label'] }}">{{ $filter['label'] }}<i class="bi bi-x-lg"></i></a>@endforeach
    <a class="active-filters__clear" href="{{ $clear }}">Clear all</a>
  </div>
@endif
