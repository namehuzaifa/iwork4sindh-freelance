@props(['user'])
@php
  [$class, $label] = match (true) {
      $user->isSuspended() => ['bad', 'Suspended'],
      ! $user->email_verified_at => ['review', 'Email not verified'],
      ! $user->hasProfile() => ['draft', 'Profile not finished'],
      default => ['open', 'Active'],
  };
@endphp
<span class="fl-status fl-status--{{ $class }}">{{ $label }}</span>
