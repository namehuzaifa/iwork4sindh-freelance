@extends('layouts.app')
@section('title', "{$user->full_name} — {$profile->title}")
@section('description', \App\Support\RichText::excerpt($profile->overview, 155))
@php
  \App\Support\Seo::with([
      'name' => $user->full_name, 'title' => $profile->title, 'about' => \App\Support\RichText::excerpt($profile->overview, 155), 'location' => $user->location,
      'skills' => $profile->skills->take(5)->pluck('name')->implode(', '), 'rate' => \App\Support\Money::format($profile->hourly_rate, $profile->rate_currency).'/hr',
  ], $user->photo_url);
  $me = auth('web')->user();
  $presence = $user->setRelation('freelancerProfile', $profile)->presence();
  $rate = \App\Support\Money::format($profile->hourly_rate, $profile->rate_currency);
  $canHire = ! $own && (! $me || $me->isClient());
  $portfolio = $profile->portfolioItems;
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('home') }}">Freelancing</a><i class="bi bi-chevron-right"></i><a href="{{ route('find-talent') }}">Find Talent</a><i class="bi bi-chevron-right"></i><span aria-current="page">{{ $user->full_name }}</span></nav>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if ($own)
      <div class="card fl-own mb-6">
        <div class="row-between"><div><strong>This is how clients see your profile</strong><span class="help">Visibility: {{ $profile->visibility_label }}. <a href="{{ route('freelancer.profile.edit') }}#sec-settings">Change</a></span></div><a class="btn btn-primary btn-sm" href="{{ route('freelancer.profile.edit') }}"><i class="bi bi-pencil"></i>Edit profile</a></div>
        @if ($todo || $services->isEmpty())
          <p class="help mb-2 mt-4">Parts you have not filled in are hidden from clients. A fuller profile gets more work:</p>
          <ul class="fl-tasks">
            @if ($services->isEmpty())<li><a href="{{ route('my-services.create') }}"><i class="bi bi-plus-circle"></i>Offer a service at a fixed price</a></li>@endif
            @foreach ($todo as $task)<li><a href="{{ $task['section'] ? route('freelancer.profile.edit').'#sec-'.$task['section'] : route('find-work') }}"><i class="bi bi-plus-circle"></i>{{ $task['label'] }} <b>+{{ $task['points'] }}%</b></a></li>@endforeach
          </ul>
        @endif
      </div>
    @endif
    <div class="fl-layout fl-layout--right">
      <div class="stack">
        <div class="card">
          <div class="fl-profile-head">
            <div class="fl-profile-head__ava"><x-avatar :user="$user" size="xl" />@if ($presence['state'] === 'online')<span class="fl-online" title="Online now" aria-label="Online now"></span>@endif</div>
            <div class="fl-profile-head__info">
              <h1>{{ $user->full_name }} <x-identity-badge :user="$user" /> @if ($profile->isTopRated())<x-freelancer-badge :profile="$profile" />@elseif ($facts['new'])<span class="fl-top fl-top--new"><i class="bi bi-stars"></i>New freelancer</span>@endif</h1>
              <p class="fl-profile-head__title"><span>{{ $profile->title }}</span></p>
              <ul class="fl-meta">
                <li><i class="bi bi-geo-alt"></i><span>{{ $user->location }}</span></li>
                <li><i class="bi bi-bar-chart"></i><span>{{ $profile->level_label }}</span></li>
                <li class="fl-status-label fl-status-label--{{ $presence['state'] }}">@if ($presence['state'] === 'away')<i class="bi bi-moon"></i>@else<span class="fl-online"></span>@endif{{ $presence['label'] }}</li>
                @if ($profile->local_time)<li><i class="bi bi-globe2"></i><span>Local time {{ $profile->local_time }}</span></li>@endif
              </ul>
            </div>
          </div>
          <x-freelancer-proof :facts="$facts" />
          @if ($profile->skills->isNotEmpty())<div class="fl-skills mt-6">@foreach ($profile->skills as $skill)<a class="chip chip--sm" href="{{ route('find-talent', ['q' => $skill->name]) }}">{{ $skill->name }}</a>@endforeach</div>@endif
        </div>

        @if ($services->isNotEmpty())
          <section id="services" aria-labelledby="svcTitle"><h2 class="fl-h2" id="svcTitle">Services <span>{{ $own ? '' : 'Fixed price, ready to order' }}</span>@if ($own)<a class="btn btn-ghost btn-sm" href="{{ route('freelancer.profile.edit') }}#sec-services"><i class="bi bi-pencil"></i>Manage</a>@endif</h2>
            <div @class(['grid grid-3', 'fl-few' => $services->count() > 6]) id="svcList">@foreach ($services as $service)<x-service-card :service="$service" :seller="false" />@endforeach</div>
            @if ($services->count() > 6)<button class="btn btn-outline btn-sm mt-4" type="button" data-show-all="svcList">Show all {{ $services->count() }} services</button>@endif</section>
        @endif

        @if ($portfolio->isNotEmpty())
          <section id="portfolio" aria-labelledby="pfTitle"><h2 class="fl-h2" id="pfTitle">Portfolio <span>{{ $portfolio->count() }} {{ Str::plural('project', $portfolio->count()) }}</span></h2>
            <div @class(['fl-portfolio', 'fl-portfolio--big' => $portfolio->count() >= 3 && $portfolio->first()->cover_url])>
              @foreach ($portfolio as $item)
                <a class="fl-port" href="{{ route('freelancers.portfolio', [$user->slug, $item->id]) }}">
                  <div class="fl-port__img fl-port__img--{{ 'abcd'[$loop->index % 4] }}">@if ($item->cover_url)<img src="{{ $item->cover_url }}" alt="" loading="lazy">@else<i class="bi bi-folder2-open"></i>@endif</div>
                  <span>{{ $item->title }}@if ($item->role)<small>{{ $item->role }}</small>@endif</span>
                </a>
              @endforeach
            </div></section>
        @endif

        <div class="card prose"><h2>About {{ $user->first_name }}</h2><x-rich :value="$profile->overview" data-more="420" />
          <dl class="fl-about">
            @if ($profile->category)<div><dt>Category</dt><dd>{{ $profile->category->name }}</dd></div>@endif
            <div><dt>Looking for</dt><dd>{{ $profile->preference_label }}</dd></div>
            @if ($profile->languages->isNotEmpty())<div><dt>Languages</dt><dd>@foreach ($profile->languages as $language)<span>{{ $language->name }} <small>{{ $language->level }}</small></span>@endforeach</dd></div>@endif
          </dl>
        </div>

        @if ($profile->video_id)<div class="card"><h2 class="card-title">Introduction video</h2><x-video :id="$profile->video_id" :title="'Introduction of '.$user->full_name" /></div>@endif

        @if ($reviews->isNotEmpty())
          <div class="card" id="reviews"><h2 class="card-title">What clients say</h2>
            @if ($facts['reviews'] >= 2)
              <div class="fl-ratings">
                <div class="fl-ratings__avg"><strong>{{ number_format($facts['rating'], 1) }}</strong><x-stars :rating="$facts['rating']" /><span>{{ number_format($facts['reviews']) }} reviews</span></div>
                <ul>@foreach ([5, 4, 3, 2, 1] as $star)
                  @php $count = $facts['stars'][$star] ?? 0; @endphp
                  <li><span>{{ $star }} {{ Str::plural('star', $star) }}</span><i aria-hidden="true"><b style="width:{{ round($count / $facts['reviews'] * 100) }}%"></b></i><span>{{ $count }}</span></li>
                @endforeach</ul>
              </div>
            @endif
            <x-review-list :reviews="$reviews" empty="" />
          </div>
        @endif

        @foreach ([
            ['Employment history', $profile->experiences, 'bi-building', '', fn ($item) => $item->title.' — '.$item->company],
            ['Education', $profile->educations, 'bi-mortarboard', '', fn ($item) => $item->heading],
            ['Certifications', $profile->certifications, 'bi-award', 'icon-box--green', fn ($item) => $item->name],
        ] as [$heading, $items, $icon, $class, $title])
          @if ($items->isNotEmpty())
            <div class="card"><h2 class="card-title">{{ $heading }}</h2>
              @foreach ($items as $item)
                <div class="fl-item-row"><span class="icon-box {{ $class }}"><i class="bi {{ $icon }}"></i></span><div><strong>{{ $title($item) }}</strong><span>{{ $item->summary }}</span>@if ($item->description)<x-rich class="rich--sm" :value="$item->description" data-more="120" />@endif</div></div>
              @endforeach
            </div>
          @endif
        @endforeach
      </div>

      <aside class="fl-side">
        <div class="card fl-hire">
          <div class="fl-hire__rate"><strong>{{ $rate }}</strong><span>per hour</span></div>
          <ul class="fl-qa">
            <li><i class="bi bi-clock"></i>{{ $profile->availability_label }}</li>
            @if ($profile->schedule_label)<li><i class="bi bi-calendar-week"></i><span>Usually online: {{ $profile->schedule_label }}</span></li>@endif
            <li><i class="bi bi-calendar3"></i>Member since {{ $user->created_at->format('M Y') }}</li>
          </ul>
          @if ($canHire)
            @if ($me)<button class="btn btn-primary btn-lg btn-block" type="button" data-modal-open="inviteModal"><i class="bi bi-send"></i>Invite to project</button>
            @else<a class="btn btn-primary btn-lg btn-block" href="{{ route('signup', ['role' => 'client']) }}"><i class="bi bi-send"></i>Invite to project</a>@endif
            @if ($services->isNotEmpty())<a class="btn btn-outline btn-block" href="#services"><i class="bi bi-bag-check"></i>Order a service</a>@endif
            @if ($me)
              @php $saved = $me->hasSavedFreelancer($user); @endphp
              <button @class(['fl-like fl-like--wide', 'is-on' => $saved]) type="button" data-save="{{ route('talent.save', $user->slug) }}" data-save-kind="freelancer" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? 'Remove from saved' : 'Save' }} {{ $user->full_name }}"><i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}"></i></button>
            @endif
          @endif
          <p class="fl-nofee"><i class="bi bi-shield-check"></i><span><b>No platform fee.</b> Clients pay what they agree on, and freelancers keep all of it.</span></p>
        </div>
        @if ($profile->links)
          <div class="card"><h2 class="card-title tag-title">Linked accounts</h2>
            <ul class="fl-links">
              @foreach (array_intersect_key(config('marketplace.linked_accounts'), $profile->links) as $site => [$name, $icon])
                <li><a href="{{ $profile->links[$site] }}" target="_blank" rel="noopener noreferrer nofollow"><i class="bi {{ $icon }}"></i><span><strong>{{ $name }}</strong><small>{{ \App\Support\LinkedAccount::name($site, $profile->links[$site]) }}</small></span><i class="bi bi-box-arrow-up-right"></i></a></li>
              @endforeach
            </ul>
            <p class="help mb-0 mt-4">Added by {{ $user->first_name }}. We do not check these accounts.</p>
          </div>
        @endif
      </aside>
    </div>
    @if ($similar->isNotEmpty())
      <h2 class="fl-h2 mt-8">Similar freelancers</h2>
      <div class="grid grid-3">@foreach ($similar as $other)<x-freelancer-card :profile="$other" />@endforeach</div>
    @endif
  </div>
</section>
@if ($canHire)
  <div class="fl-cta-bar"><div><small>Hourly rate</small><strong>{{ $rate }}</strong></div>
    @if ($me)<button class="btn btn-primary" type="button" data-modal-open="inviteModal"><i class="bi bi-send"></i>Invite</button>@else<a class="btn btn-primary" href="{{ route('signup', ['role' => 'client']) }}"><i class="bi bi-send"></i>Invite</a>@endif</div>
@endif
@if ($me?->isClient())
  @php $openNow = request()->boolean('invite') || $errors->invite->any(); @endphp
  <div class="modal" id="inviteModal" @unless ($openNow) hidden @endunless role="dialog" aria-modal="true" aria-labelledby="invTitle">
    <div class="modal__box">
      <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
      <h2 id="invTitle">Invite to a project</h2>
      @if ($inviteProjects->isEmpty())
        <p class="text-muted">You have no open project. Post one first, then invite {{ $user->first_name }} to send a proposal.</p>
        <a class="btn btn-primary btn-block" href="{{ route('post-project') }}"><i class="bi bi-plus-lg"></i>Post a project</a>
      @else
        <p class="text-muted">{{ $user->first_name }} sees the invitation under “Proposals” and can send you a proposal.</p>
        <form class="form-stack" method="post" action="{{ route('talent.invite', $user->slug) }}" data-once>
          @csrf
          @if ($errors->invite->any())<p class="help text-danger mb-0" role="alert">{{ $errors->invite->first() }}</p>@endif
          <div class="field"><label class="label" for="invProj">Your project</label>
            <select class="select" id="invProj" name="project">
              @foreach ($inviteProjects as $project)<option value="{{ $project->id }}" @selected(old('project') == $project->id) @disabled($project->invite_note)>{{ Str::limit($project->title, 70) }}{{ $project->invite_note ? " ({$project->invite_note})" : '' }}</option>@endforeach
            </select>
          </div>
          <div class="field"><label class="label" for="invMsg">Message <span class="help">(optional)</span></label><textarea class="textarea" id="invMsg" name="message" rows="4" maxlength="1000" data-editor>{{ old('message', 'Hi! I’d like to invite you to submit a proposal for my project. Your profile looks like a great fit.') }}</textarea></div>
          <button class="btn btn-primary btn-block" type="submit" @disabled($inviteProjects->every(fn ($p) => $p->invite_note))><i class="bi bi-send"></i>Send invitation</button>
        </form>
      @endif
    </div>
  </div>
@endif
@endsection
