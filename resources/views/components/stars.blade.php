@props(['rating'])
{{-- 4.5 → ★★★★½ --}}
@php $full = round($rating * 2) / 2; @endphp
<span {{ $attributes->class('fl-stars') }} role="img" aria-label="Rated {{ $rating }} out of 5">@for ($i = 1; $i <= 5; $i++)<i class="bi {{ $full >= $i ? 'bi-star-fill' : ($full >= $i - 0.5 ? 'bi-star-half' : 'bi-star') }}"></i>@endfor</span>
