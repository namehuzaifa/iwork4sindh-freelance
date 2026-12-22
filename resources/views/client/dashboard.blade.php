@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<section class="fl-wrap">
  <div class="container">
    <div class="fl-page-head">
      <div>
        <h1>{{ $welcome ? 'Welcome to iWork4Sindh Freelancing! 🎉' : "Assalam o Alaikum, {$user->display_name} 👋" }}</h1>
        <p>{{ $welcome ? 'Post your first project and start receiving proposals from freelancers.' : 'Manage your projects, proposals and hires.' }}</p>
      </div>
      <div class="row"><a class="btn btn-outline" href="{{ $user->profile_url }}"><i class="bi bi-eye"></i>View profile</a><a class="btn btn-primary" href="{{ route('post-project') }}"><i class="bi bi-plus-lg"></i>Post a project</a></div>
    </div>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @foreach ($declined as $offer)
      <x-callout tone="bad" icon="bi-x-circle" :title="$offer->freelancer->full_name.' declined your offer for “'.$offer->title.'”'" :meta="$offer->amount_label.' · declined '.$offer->responded_at->diffForHumans()">
        <div class="fl-callout__body"><strong>Reason:</strong> {{ $offer->decline_reason ?: 'No reason given.' }}</div>
        <x-slot:actions>
          <a class="btn btn-primary btn-sm" href="{{ route('offers.create', [$offer->proposal_id, 'from' => $offer->id]) }}"><i class="bi bi-pencil-square"></i>Edit &amp; send again</a>
          <a class="btn btn-outline btn-sm" href="{{ route('offers.show', $offer) }}">View offer</a>
        </x-slot:actions>
      </x-callout>
    @endforeach
    @if ($welcome)
      <div class="fl-start"><h2>Get started</h2><p>Three steps to your first hire.</p><div class="fl-start__steps">
        <div class="fl-start__step is-done"><div class="row"><span class="fl-start__n"><i class="bi bi-check-lg"></i></span><strong>Set up your profile</strong></div><p>Business details added.</p><a class="link-arrow" href="{{ route('client.profile.edit') }}">Edit <i class="bi bi-arrow-right"></i></a></div>
        <div class="fl-start__step"><div class="row"><span class="fl-start__n">2</span><strong>Post a project</strong></div><p>Describe the work and set a budget in PKR, USD or EUR.</p><a class="btn btn-primary btn-sm" href="{{ route('post-project') }}">Post a project</a></div>
        <div class="fl-start__step"><div class="row"><span class="fl-start__n">3</span><strong>Choose a freelancer</strong></div><p>Compare proposals and send an offer.</p><a class="btn btn-outline btn-sm" href="{{ route('find-talent') }}">Find talent</a></div>
      </div></div>
    @endif
    <div class="kpis">
      @foreach ([
        ['bi-megaphone', $counts['open'], 'Open '.Str::plural('project', $counts['open']), false],
        ['bi-envelope-paper', $counts['proposals'], Str::plural('Proposal', $counts['proposals']).' to review', false],
        ['bi-kanban', $counts['progress'], 'In progress', $counts['progress'] > 0],
        ['bi-collection', $counts['posted'], 'Projects posted', false],
      ] as [$icon, $value, $label, $green])
        <div class="card kpi"><span @class(['icon-box', 'icon-box--green' => $green])><i class="bi {{ $icon }}"></i></span><div><strong>{{ number_format($value) }}</strong><span>{{ $label }}</span></div></div>
      @endforeach
    </div>
    <div class="fl-layout fl-layout--right">
      <div class="card card--flush">
        <div class="card__head" style="padding-bottom:0;border-bottom:0"><h2>Your projects</h2></div>
        <nav class="fl-tabbar" style="padding-inline:var(--s-6);margin-bottom:0" aria-label="Your projects">
          @foreach (['open' => ['Open', $counts['open']], 'progress' => ['In progress', $counts['progress']], 'closed' => ['Closed', $counts['closed']]] as $value => [$label, $count])
            <a href="{{ route('dashboard', $value === 'open' ? [] : ['tab' => $value]) }}" @class(['is-active' => $tab === $value]) @if ($tab === $value) aria-current="page" @endif>{{ $label }}<span class="count">{{ $count }}</span></a>
          @endforeach
        </nav>
        @if ($tab === 'progress')
          @forelse ($contracts as $contract)
            @include('contracts._row')
          @empty
            <x-empty icon="bi-kanban" title="No projects in progress" text="A project appears here when a freelancer accepts your offer." />
          @endforelse
        @else
          @forelse ($projects as $project)
            <div class="fl-row">
              <div class="break-anywhere"><h3><a href="{{ route($project->isOpen() ? 'projects.proposals' : 'projects.show', $project) }}">{{ $project->title }}</a></h3>
                <div class="fl-row__meta">
                  <span class="fl-status fl-status--{{ $project->isOpen() ? 'open' : ($project->isRemoved() ? 'bad' : 'done') }}">{{ $project->isRemoved() ? 'Removed by our team' : \App\Models\Project::STATUSES[$project->status] }}</span>
                  <span>Posted {{ $project->created_at->diffForHumans() }}</span><span class="fl-amount">{{ $project->budget_label }}</span><span>{{ $project->type_label }}</span>
                </div>
                @if ($project->isRemoved())<p class="help mb-0 mt-2 break-anywhere">Reason: {{ $project->removed_reason }}</p>@endif
              </div>
              <div class="fl-row__actions">
                @if ($project->isOpen())
                  <div class="fl-row__nums"><div><strong>{{ $project->proposals_count }}</strong><span>{{ Str::plural('Proposal', $project->proposals_count) }}</span></div><div><strong>{{ $project->shortlisted_count }}</strong><span>Shortlisted</span></div></div>
                  <a class="btn btn-primary btn-sm" href="{{ route('projects.proposals', $project) }}">Review proposals</a>
                  <a class="btn btn-outline btn-sm" href="{{ route('projects.edit', $project) }}">Edit</a>
                  <form method="post" action="{{ route('projects.close', $project) }}" data-confirm="Close this project? Freelancers will no longer find it, and offers nobody answered can no longer be accepted. You can open it again later.">@csrf<button class="btn btn-ghost btn-sm" type="submit">Close</button></form>
                @elseif (! $project->isRemoved())
                  @if ($project->proposals_count)<a class="btn btn-ghost btn-sm" href="{{ route('projects.proposals', $project) }}">{{ $project->proposals_count }} {{ Str::plural('proposal', $project->proposals_count) }}</a>@endif
                  <form method="post" action="{{ route('projects.reopen', $project) }}">@csrf<button class="btn btn-outline btn-sm" type="submit">Open again</button></form>
                @endif
              </div>
            </div>
          @empty
            @if ($tab === 'open')
              <x-empty icon="bi-megaphone" :title="$counts['posted'] ? 'No open projects' : 'No projects yet'" text="Post a project to start receiving proposals."><a class="btn btn-primary btn-sm" href="{{ route('post-project') }}">Post a project</a></x-empty>
            @else
              <x-empty icon="bi-archive" title="No closed projects" text="Projects you close appear here. You can open them again at any time." />
            @endif
          @endforelse
          {{ $projects->links() }}
        @endif
      </div>
      <aside class="fl-side">
        <div class="card"><h2 class="card-title tag-title">Freelancers to look at</h2>
          <div class="stack">
            @forelse ($recommended as $profile)
              <a class="fl-mini" href="{{ $profile->user->profile_url }}"><x-avatar :user="$profile->user" /><div><strong>{{ $profile->user->full_name }}</strong><small>{{ $profile->title }} · {{ $profile->user->country_name }}</small></div></a>
            @empty
              <p class="text-muted mb-0">New freelancers will appear here.</p>
            @endforelse
          </div>
          <a class="link-arrow mt-4" href="{{ route('find-talent') }}">Search talent <i class="bi bi-arrow-right"></i></a>
        </div>
      </aside>
    </div>
  </div>
</section>
@endsection
