@props(['profile', 'heading' => 'h3'])
{{-- Load lists withStats() and with(['user', 'skills']). --}}
@php
  $user = $profile->user->setRelation('freelancerProfile', $profile); // the online dot reads the profile's availability
  $me = auth('web')->user();
  $canInvite = ! $me || $me->isClient();
@endphp
<article class="fl-fcard reveal">
  <div class="fl-fcard__head">
    <div class="fl-fcard__ava"><x-avatar :user="$user" size="lg" />@if ($user->isOnline())<span class="fl-online" title="Online now" aria-label="Online now"></span>@endif</div>
    <div class="fl-fcard__id">
      <{{ $heading }} class="fl-fcard__name"><a href="{{ $user->profile_url }}">{{ $user->full_name }}</a> <x-identity-badge :user="$user" short /> <x-freelancer-badge :profile="$profile" /></{{ $heading }}>
      <p>{{ $profile->title }}</p>
      <span class="fl-fcard__loc"><i class="bi bi-geo-alt"></i>{{ $user->location }} · {{ $profile->level_label }}</span>
    </div>
    @if ($me?->isClient())
      @php $saved = $me->hasSavedFreelancer($user); @endphp
      <button @class(['fl-like', 'is-on' => $saved]) type="button" data-save="{{ route('talent.save', $user->slug) }}" data-save-kind="freelancer" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? 'Remove from saved' : 'Save' }} {{ $user->full_name }}"><i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}"></i></button>
    @endif
  </div>
  <x-freelancer-stats :profile="$profile" />
  @unless ($profile->isAvailable())<p class="help mb-0"><i class="bi bi-moon"></i> Not available right now</p>@endunless
  <p class="fl-fcard__ov">{{ \App\Support\RichText::excerpt($profile->overview, 400) }}</p>
  <div class="fl-skills">
    @foreach ($profile->skills->take(4) as $skill)<span class="chip chip--sm">{{ $skill->name }}</span>@endforeach
    @if ($profile->skills->count() > 4)<span class="chip chip--sm chip--more">+{{ $profile->skills->count() - 4 }}</span>@endif
  </div>
  <div @class(['fl-fcard__foot', 'fl-fcard__foot--one' => ! $canInvite])>
    <a class="btn btn-outline btn-sm" href="{{ $user->profile_url }}">View profile</a>
    @if ($canInvite)<a class="btn btn-primary btn-sm" href="{{ $me ? $user->profile_url.'?invite=1' : route('signup', ['role' => 'client']) }}"><i class="bi bi-send"></i>Invite</a>@endif
  </div>
</article>
