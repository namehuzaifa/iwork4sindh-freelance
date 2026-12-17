@props(['profile'])
@php $user = $profile->user; @endphp
<article class="fl-fcard reveal">
  <div class="fl-fcard__head">
    <div class="fl-fcard__ava"><x-avatar :user="$user" size="lg" />@if ($user->isOnline())<span class="fl-online" title="Online now" aria-label="Online now"></span>@endif</div>
    <div class="fl-fcard__id">
      <h3><a href="{{ $user->profile_url }}">{{ $user->full_name }}</a></h3>
      <p>{{ $profile->title }}</p>
      <span class="fl-fcard__loc"><i class="bi bi-geo-alt"></i>{{ $user->location }}</span>
    </div>
  </div>
  <div class="fl-fcard__stats fl-fcard__stats--two">
    <div><strong>{{ \App\Support\Money::format($profile->hourly_rate, $profile->rate_currency) }}<small>/hr</small></strong><span>Hourly rate</span></div>
    <div><strong>{{ $profile->level_label }}</strong><span>Experience</span></div>
  </div>
  <p class="fl-fcard__ov">{{ $profile->overview }}</p>
  <div class="fl-skills">
    @foreach ($profile->skills->take(4) as $skill)<span class="chip chip--sm">{{ $skill->name }}</span>@endforeach
    @if ($profile->skills->count() > 4)<span class="chip chip--sm chip--more">+{{ $profile->skills->count() - 4 }}</span>@endif
  </div>
  <div class="fl-fcard__foot fl-fcard__foot--one"><a class="btn btn-outline btn-sm" href="{{ $user->profile_url }}">View profile</a></div>
</article>
