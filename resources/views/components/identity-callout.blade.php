@props(['user'])
{{-- Top of the dashboard: only when the person has to do something --}}
@php
  use App\Support\Identity;
  $state = Identity::on() ? Identity::state($user) : 'verified';
@endphp
@if ($state === 'rejected')
  <x-callout tone="bad" icon="bi-x-circle" title="We could not verify your identity">
    <p class="mb-0 mt-2">See what to correct, then send your documents again.</p>
    <x-slot:actions><a class="btn btn-primary btn-sm" href="{{ route('identity') }}">See what to do</a></x-slot:actions>
  </x-callout>
@elseif ($state === 'none' && Identity::required())
  <x-callout tone="warn" icon="bi-shield-exclamation" title="Verify your identity">
    <p class="mb-0 mt-2">{{ $user->isFreelancer() ? 'You need it to send proposals and to be hired.' : 'You need it to accept a bid. You can post projects and receive proposals right away.' }} It takes about 5 minutes.</p>
    <x-slot:actions><a class="btn btn-primary btn-sm" href="{{ route('identity') }}">Verify identity</a></x-slot:actions>
  </x-callout>
@endif
