@extends('layouts.app')
@section('title', $project->title)
@section('description', \App\Support\RichText::excerpt($project->description, 155))
@php
  $me = auth()->user();
  $canApply = $me?->isFreelancer() && $project->acceptsFreelancersFrom($me->country_code);
  [$statusLabel, $statusClass] = match (true) {
      $project->isRemoved() => ['Removed by our team', 'bad'],
      $project->isOpen() => ['Open for proposals', 'open'],
      $project->isHired() => ['Freelancer hired', 'progress'],
      default => ['Closed', 'done'],
  };
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('home') }}">Freelancing</a><i class="bi bi-chevron-right"></i><a href="{{ route('find-work') }}">Find Work</a><i class="bi bi-chevron-right"></i><span aria-current="page">Project details</span></nav>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif
    @if ($invitation && $project->isOpen())<x-note icon="bi-envelope-paper"><strong>{{ $client->display_name }} invited you to send a proposal.</strong>@if ($invitation->message) “{{ \App\Support\RichText::excerpt($invitation->message, 200) }}”@endif</x-note>@endif
    @if ($project->isRemoved())<x-note icon="bi-exclamation-triangle" warn><strong>Only you can see this project.</strong> Our team removed it. Reason: {{ $project->removed_reason }} <a href="{{ route('contact') }}">Contact us</a> if you think this is a mistake.</x-note>@endif
    <div class="fl-layout fl-layout--right">
      <article class="card card--flush">
        <div class="fl-section">
          <div class="row-between"><span class="fl-pcard__posted">Posted {{ $project->created_at->diffForHumans() }}</span><span class="fl-status fl-status--{{ $statusClass }}">{{ $statusLabel }}</span></div>
          <h1 class="mt-4 break-anywhere" style="font-size:var(--fs-3xl)">{{ $project->title }}</h1>
          <div class="row" style="flex-wrap:wrap;gap:8px"><a class="badge" href="{{ route('find-work', ['cat' => $project->category->slug]) }}">{{ $project->category->name }}</a><span class="badge badge-gray">Talent: {{ $project->talent_label }}</span>@if ($project->is_featured)<span class="fl-feat"><i class="bi bi-lightning-charge-fill"></i>Featured</span>@endif</div>
        </div>
        <div class="fl-section"><div class="fl-facts">
          @foreach ([
            ['bi-bounding-box', "{$project->size_label} project", 'Project size'],
            ['bi-bar-chart', $project->level_label, 'Experience level'],
            ['bi-calendar3', $project->duration_label, 'Project length'],
            ['bi-clock', $project->commitment_label, 'Weekly commitment'],
          ] as [$icon, $value, $label])
            <div class="fl-fact"><i class="bi {{ $icon }}"></i><div><strong>{{ $value }}</strong><span>{{ $label }}</span></div></div>
          @endforeach
        </div></div>
        <div class="fl-section prose"><h2>About the project</h2><x-rich :value="$project->description" /></div>
        @if ($project->skills->isNotEmpty())<div class="fl-section"><h2>Skills and expertise</h2><div class="fl-skills">@foreach ($project->skills as $skill)<a class="chip chip--sm" href="{{ route('find-work', ['q' => $skill->name]) }}">{{ $skill->name }}</a>@endforeach</div></div>@endif
        @if ($project->attachments->isNotEmpty())
          <div class="fl-section"><h2>Attachments</h2><div class="fl-files">
            @foreach ($project->attachments as $file)
              <div class="fl-file"><i class="bi {{ $file->icon }}"></i><div class="break-anywhere"><strong>{{ $file->name }}</strong><small>{{ $file->size_label }}</small></div><a class="btn btn-outline btn-sm" href="{{ route('projects.file', $file) }}" aria-label="Download {{ $file->name }}"><i class="bi bi-download"></i>{{ $me ? 'Download' : 'Log in to download' }}</a></div>
            @endforeach
          </div></div>
        @endif
        @if ($project->screening_question)<div class="fl-section"><h2>Screening question</h2><ul class="fl-qa"><li><i class="bi bi-question-circle"></i><span class="break-anywhere">{{ $project->screening_question }}</span></li></ul></div>@endif
      </article>
      <aside class="fl-side">
        <div class="card"><span class="help">{{ $project->budget_type === 'hourly' ? 'Hourly rate' : 'Fixed-price budget' }}</span><div class="fl-amount fl-amount--lg">{{ $project->budget_label }}</div>
          <p class="help mt-2 mb-0"><i class="bi bi-people"></i> Proposals: <b>{{ number_format($proposalCount) }}</b></p>
          <div class="form-stack mt-4">
            @if ($own)
              @if ($project->isHired())
                @if ($project->contract)<a class="btn btn-primary btn-lg btn-block" href="{{ route('contracts.show', $project->contract) }}"><i class="bi bi-kanban"></i>Open contract</a>@endif
                <a class="btn btn-outline btn-block" href="{{ route('projects.proposals', $project) }}">View proposals</a>
              @elseif (! $project->isRemoved())
                <a class="btn btn-primary btn-lg btn-block" href="{{ route('projects.proposals', $project) }}"><i class="bi bi-envelope-paper"></i>Review proposals ({{ $proposalCount }})</a>
                <a class="btn btn-outline btn-block" href="{{ route('projects.edit', $project) }}"><i class="bi bi-pencil"></i>Edit project</a>
                @if ($project->isOpen())
                  <a class="btn btn-ghost btn-block" href="{{ route('find-talent', ['cat' => $project->category->slug]) }}"><i class="bi bi-person-plus"></i>Invite freelancers</a>
                  <form method="post" action="{{ route('projects.close', $project) }}" data-confirm="Close this project? Freelancers will no longer find it, and offers nobody answered can no longer be accepted. You can open it again later.">@csrf<button class="btn btn-ghost btn-block" type="submit">Close project</button></form>
                @else
                  <form method="post" action="{{ route('projects.reopen', $project) }}">@csrf<button class="btn btn-outline btn-block" type="submit">Open again</button></form>
                @endif
              @endif
            @elseif ($myProposal)
              <div class="note"><i class="bi bi-send-check"></i><div>You sent a proposal {{ $myProposal->created_at->diffForHumans() }}: {{ $myProposal->amount_label }}.</div></div>
              <a class="btn btn-primary btn-lg btn-block" href="{{ route('proposals.show', $myProposal->id) }}">View your proposal</a>
            @elseif (! $project->isOpen())
              <div class="note"><i class="bi bi-lock"></i><div>This project is no longer accepting proposals.</div></div>
              @if ($me?->isFreelancer() && $me->hasSaved($project))<button class="btn btn-outline btn-block is-on" type="button" data-save="{{ route('projects.save', $project) }}" aria-pressed="true"><i class="bi bi-heart-fill"></i><span data-save-text>Saved</span></button>@endif
            @elseif (! $me)
              <a class="btn btn-primary btn-lg btn-block" href="{{ route('proposals.create', $project->slug) }}">Log in to apply</a>
              <a class="btn btn-outline btn-block" href="{{ route('signup', ['role' => 'freelancer']) }}">Sign up as a freelancer</a>
            @elseif ($me->isFreelancer())
              @if ($canApply)
                <a class="btn btn-primary btn-lg btn-block" href="{{ route('proposals.create', $project->slug) }}">Submit a proposal</a>
              @else
                <div class="note"><i class="bi bi-geo-alt"></i><div>The client is looking for freelancers based in Pakistan.</div></div>
              @endif
              @php $saved = $me->hasSaved($project); @endphp
              <button @class(['btn btn-outline btn-block', 'is-on' => $saved]) type="button" data-save="{{ route('projects.save', $project) }}" aria-pressed="{{ $saved ? 'true' : 'false' }}"><i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}"></i><span data-save-text>{{ $saved ? 'Saved' : 'Save project' }}</span></button>
            @else
              <div class="note"><i class="bi bi-info-circle"></i><div>You’re signed in as a client. Only freelancer accounts can apply.</div></div>
              <a class="btn btn-outline btn-block" href="{{ route('post-project') }}">Post a similar project</a>
            @endif
          </div>
        </div>
        <div class="card"><h2 class="card-title tag-title">About the client</h2>
          <a class="fl-mini mb-4" href="{{ $client->profile_url }}"><x-avatar :user="$client" /><div><strong>{{ $client->display_name }}</strong><small>{{ $client->location }}</small></div></a>
          <div class="fl-client">
            @if ($client->clientProfile?->industry)<div class="fl-client__row"><span>Industry</span><strong>{{ $client->clientProfile->industry }}</strong></div>@endif
            <div class="fl-client__row"><span>Projects posted</span><strong>{{ number_format($posted) }}</strong></div>
            <div class="fl-client__row"><span>Open now</span><strong>{{ number_format($openCount) }}</strong></div>
            <div class="fl-client__row"><span>Member since</span><strong>{{ $client->created_at->format('M Y') }}</strong></div>
          </div>
        </div>
      </aside>
    </div>
    @if ($similar->isNotEmpty())
      <div class="section-head mt-8" style="margin-bottom:var(--s-5)"><div><h2>{{ $similar->first()->category_id === $project->category_id ? 'Similar projects' : 'More projects' }}</h2></div></div>
      <div class="grid grid-2">@foreach ($similar as $item)<x-project-card :project="$item" />@endforeach</div>
    @endif
  </div>
</section>
@endsection
