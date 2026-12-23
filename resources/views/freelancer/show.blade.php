@extends('layouts.app')
@section('title', "{$user->full_name} — {$profile->title}")
@section('description', \App\Support\RichText::excerpt($profile->overview, 155))
@php $me = auth('web')->user(); @endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('home') }}">Freelancing</a><i class="bi bi-chevron-right"></i><a href="{{ route('find-talent') }}">Find Talent</a><i class="bi bi-chevron-right"></i><span aria-current="page">{{ $user->full_name }}</span></nav>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if ($own)<div class="note mb-6"><i class="bi bi-eye"></i><div>This is how clients see your profile. <a href="{{ route('freelancer.profile.edit') }}">Edit profile</a><br><span class="help">Visibility: {{ $profile->visibility_label }}. <a href="{{ route('freelancer.profile.edit') }}#sec-settings">Change</a></span></div></div>@endif
    <div class="card mb-6">
      <div class="fl-profile-head">
        @php $presence = $user->setRelation('freelancerProfile', $profile)->presence(); @endphp
        <div class="fl-profile-head__ava"><x-avatar :user="$user" size="xl" />@if ($presence['state'] === 'online')<span class="fl-online" title="Online now" aria-label="Online now"></span>@endif</div>
        <div class="fl-profile-head__info">
          <h1>{{ $user->full_name }}</h1>
          <p class="fl-profile-head__title"><span>{{ $profile->title }}</span></p>
          <ul class="fl-meta">
            <li><i class="bi bi-geo-alt"></i><span>{{ $user->location }}</span></li>
            @unless ($presence['state'] === 'away')<li><i class="bi bi-clock"></i><span>{{ $profile->availability_label }}</span></li>@endunless
            <li><i class="bi bi-calendar3"></i><span>Member since {{ $user->created_at->format('M Y') }}</span></li>
            <li class="fl-status-label fl-status-label--{{ $presence['state'] }}">@if ($presence['state'] === 'away')<i class="bi bi-moon"></i>@else<span class="fl-online"></span>@endif{{ $presence['label'] }}</li>
            @if ($profile->local_time)<li><i class="bi bi-globe2"></i><span>Local time {{ $profile->local_time }}</span></li>@endif
          </ul>
          @if ($profile->schedule_label)<p class="fl-schedule">Usually online: {{ $profile->schedule_label }}</p>@endif
        </div>
        <div class="job-hero__actions">
          @if ($own)
            <a class="btn btn-primary" href="{{ route('freelancer.profile.edit') }}"><i class="bi bi-pencil"></i>Edit profile</a>
          @elseif (! $me)
            <a class="btn btn-primary" href="{{ route('signup', ['role' => 'client']) }}"><i class="bi bi-send"></i>Invite to project</a>
          @elseif ($me->isClient())
            @php $saved = $me->hasSavedFreelancer($user); @endphp
            <button @class(['fl-like', 'is-on' => $saved]) type="button" data-save="{{ route('talent.save', $user->slug) }}" data-save-kind="freelancer" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? 'Remove from saved' : 'Save' }} {{ $user->full_name }}"><i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}"></i></button>
            <button class="btn btn-primary" type="button" data-modal-open="inviteModal"><i class="bi bi-send"></i>Invite to project</button>
          @endif
        </div>
      </div>
      <div class="fl-profile-stats mt-6">
        <div><strong>{{ \App\Support\Money::format($profile->hourly_rate, $profile->rate_currency) }}/hr</strong><span>Hourly rate</span></div>
        <div><strong>{{ $profile->level_label }}</strong><span>Experience level</span></div>
        @php [$rating, $reviewCount] = $user->ratingSummary(); @endphp
        <div>@if ($reviewCount)<strong>{{ number_format($rating, 1) }} <i class="bi bi-star-fill fl-star-gold" aria-hidden="true"></i></strong><span>{{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}</span>@else<strong>New</strong><span>No reviews yet</span>@endif</div>
        <div><strong>{{ number_format($completed) }}</strong><span>{{ Str::plural('Project', $completed) }} completed here</span></div>
      </div>
    </div>
    <div class="fl-layout fl-layout--right">
      <div class="stack">
        @if ($profile->video_id)<div class="card"><h2 class="card-title">Introduction video</h2><x-video :id="$profile->video_id" :title="'Introduction of '.$user->full_name" /></div>@endif
        <div class="card prose"><h2>Overview</h2><x-rich :value="$profile->overview" data-more="260" /></div>
        <div class="card" id="portfolio"><h2 class="card-title">Portfolio @if ($profile->portfolioItems->isNotEmpty())<span class="text-muted">({{ $profile->portfolioItems->count() }})</span>@endif</h2>
          @if ($profile->portfolioItems->isEmpty())
            <p class="text-muted mb-0">No portfolio projects added yet.</p>
          @else
            <div class="fl-portfolio">
              @foreach ($profile->portfolioItems as $item)
                <a class="fl-port" href="{{ route('freelancers.portfolio', [$user->slug, $item->id]) }}">
                  <div class="fl-port__img fl-port__img--{{ 'abcd'[$loop->index % 4] }}">@if ($item->cover_url)<img src="{{ $item->cover_url }}" alt="" loading="lazy">@else<i class="bi bi-folder2-open"></i>@endif</div>
                  <span>{{ $item->title }}@if ($item->role)<small>{{ $item->role }}</small>@endif</span>
                </a>
              @endforeach
            </div>
          @endif
        </div>
        <div class="card"><h2 class="card-title">Employment history</h2>
          @forelse ($profile->experiences as $item)
            <div class="fl-item-row"><span class="icon-box"><i class="bi bi-building"></i></span><div><strong>{{ $item->title }} — {{ $item->company }}</strong><span>{{ $item->summary }}</span>@if ($item->description)<x-rich class="rich--sm" :value="$item->description" data-more="120" />@endif</div></div>
          @empty
            <p class="text-muted mb-0">No employment history added yet.</p>
          @endforelse
        </div>
        <div class="card"><h2 class="card-title">Education</h2>
          @forelse ($profile->educations as $item)
            <div class="fl-item-row"><span class="icon-box"><i class="bi bi-mortarboard"></i></span><div><strong>{{ $item->heading }}</strong><span>{{ $item->summary }}</span>@if ($item->description)<x-rich class="rich--sm" :value="$item->description" data-more="120" />@endif</div></div>
          @empty
            <p class="text-muted mb-0">No education details added yet.</p>
          @endforelse
        </div>
        <div class="card"><h2 class="card-title">Certifications</h2>
          @forelse ($profile->certifications as $item)
            <div class="fl-item-row"><span class="icon-box icon-box--green"><i class="bi bi-award"></i></span><div><strong>{{ $item->name }}</strong><span>{{ $item->summary }}</span></div></div>
          @empty
            <p class="text-muted mb-0">No certifications added yet.</p>
          @endforelse
        </div>
        <div class="card"><h2 class="card-title">Work history &amp; reviews</h2><x-review-list :reviews="$reviews" empty="Reviews from clients appear here when contracts end." /></div>
      </div>
      <aside class="fl-side">
        <div class="card"><h2 class="card-title tag-title">Skills</h2><div class="fl-skills">@foreach ($profile->skills as $skill)<span class="chip chip--sm">{{ $skill->name }}</span>@endforeach</div></div>
        <div class="card"><h2 class="card-title tag-title">Languages</h2><ul class="fl-qa">
          @forelse ($profile->languages as $language)<li><i class="bi bi-translate"></i>{{ $language->name }} ({{ $language->level }})</li>@empty<li class="text-muted">No languages added yet.</li>@endforelse
        </ul></div>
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
        <div class="card"><h2 class="card-title tag-title">Looking for</h2><p class="mb-0"><i class="bi bi-calendar3 text-primary"></i> {{ $profile->preference_label }}</p></div>
        @if ($profile->category)<div class="card"><h2 class="card-title tag-title">Category</h2><p class="mb-0"><i class="bi {{ $profile->category->icon }} text-primary"></i> {{ $profile->category->name }}</p></div>@endif
      </aside>
    </div>
  </div>
</section>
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
