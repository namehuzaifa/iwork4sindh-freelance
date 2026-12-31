@props(['user', 'row' => false])
{{-- What an admin can do with an account. $row: in a list, smaller. The page needs <x-admin.suspend /> once. --}}
@php
  $size = $row ? 'btn-sm btn-icon' : 'btn-sm';
  $fill = ['_action' => route('admin.users.suspend', $user), 'reason' => '', '$text' => ['person' => $user->display_name]];
@endphp
@if ($user->hasProfile() && ! $user->isSuspended() && $user->email_verified_at)<a class="btn btn-outline {{ $size }}" href="{{ $user->profile_url }}" target="_blank" rel="noopener" @if ($row) title="Public profile" aria-label="Public profile of {{ $user->display_name }}" @endif><i class="bi bi-eye"></i>@unless ($row)Public profile @endunless</a>@endif
@unless ($user->email_verified_at)<form method="post" action="{{ route('admin.users.verify-email', $user) }}" data-confirm="Mark {{ $user->email }} as verified? Only do this if you know the address belongs to this person.">@csrf<button class="btn btn-outline {{ $size }}" type="submit" @if ($row) title="Mark email as verified" aria-label="Mark the email of {{ $user->display_name }} as verified" @endif><i class="bi bi-envelope-check"></i>@unless ($row)Mark email as verified @endunless</button></form>@endunless
@if ($user->isSuspended())
  <form method="post" action="{{ route('admin.users.reactivate', $user) }}" data-confirm="Make the account of {{ $user->display_name }} active again?">@csrf<button class="btn btn-green btn-sm" type="submit"><i class="bi bi-check-circle"></i>Reactivate</button></form>
@else
  <button class="btn {{ $row ? 'btn-outline adm-bad' : 'btn-danger' }} btn-sm" type="button" data-modal-open="suspend" data-fill="{{ json_encode($fill, JSON_UNESCAPED_SLASHES) }}"><i class="bi bi-slash-circle"></i>Suspend</button>
@endif
