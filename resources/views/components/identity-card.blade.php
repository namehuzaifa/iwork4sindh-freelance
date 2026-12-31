@props(['user'])
{{-- Side of the dashboard: where the identity check stands. Not when <x-identity-callout> already says it at the top. --}}
@php
  use App\Support\Identity;
  $state = Identity::state($user);
  [$class, $label, $text, $link] = match ($state) {
      'verified' => ['open', 'Verified', 'The “Identity verified” badge is on your profile.', null],
      'pending' => ['review', 'Being checked', 'Our team is checking your documents. We will tell you by email.', 'View status'],
      default => ['draft', 'Not verified yet', 'Get the “Identity verified” badge. '.($user->isFreelancer() ? 'Clients trust verified freelancers more.' : 'Freelancers trust verified clients more.'), 'Verify identity'],
  };
@endphp
@if (Identity::on() && $state !== 'rejected' && ! ($state === 'none' && Identity::required()))
  <div class="card"><h2 class="card-title tag-title">Identity verification</h2>
    <div class="row-between"><span class="fl-status fl-status--{{ $class }}">{{ $label }}</span>@if ($link)<a class="link-arrow" href="{{ route('identity') }}">{{ $link }} <i class="bi bi-arrow-right"></i></a>@endif</div>
    <p class="help mt-4 mb-0">{{ $text }}</p>
  </div>
@endif
