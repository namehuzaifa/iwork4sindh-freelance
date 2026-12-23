@props(['placeholder', 'clear', 'keys' => ['q']])
{{-- First field of an <form class="adm-filters">, and its buttons. $clear: the list without filters; $keys: the filters that "Clear" removes --}}
<div class="input-icon adm-filters__q"><i class="bi bi-search"></i><input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" aria-label="Search: {{ $placeholder }}"></div>
{{ $slot }}
<button class="btn btn-primary btn-sm" type="submit">Search</button>
@if (collect($keys)->contains(fn ($key) => request()->filled($key)))<a class="btn btn-ghost btn-sm" href="{{ $clear }}"><i class="bi bi-x-lg"></i>Clear</a>@endif
