@props(['user', 'size' => ''])
{{-- size: '', sm, lg, xl, or "me" for the header button. Clients get a square logo, freelancers a round photo. --}}
@php
  $name = $user->display_name;
  $url = $user->photo_url;
  $base = $size === 'me' ? 'initials' : ($user->isClient() ? 'fl-logo' : 'fl-avatar');
  $class = $base.($size && $size !== 'me' ? " {$base}--{$size}" : '');
  if ($user->isClient() && $size === 'sm') { $class = 'fl-logo fl-avatar--sm'; }
@endphp
@if ($url && $base === 'fl-avatar')
  <img {{ $attributes->class($class) }} src="{{ $url }}" alt="">
@elseif ($url)
  <span {{ $attributes->class([$class, 'has-image']) }}><img src="{{ $url }}" alt=""></span>
@else
  <span {{ $attributes->class([$class, "{$base}--ini" => $base !== 'initials']) }}>{{ $user->initials }}</span>
@endif
