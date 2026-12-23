@props(['profile'])
@if ($profile->isTopRated())<span {{ $attributes->class('fl-top') }}><i class="bi bi-award-fill"></i>Top rated</span>@endif
