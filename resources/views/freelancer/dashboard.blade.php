@extends('layouts.app')
@section('title', 'Dashboard')
@php
  $profile = $user->freelancerProfile;
  $todo = collect($strength['tasks'])->where('done', false);
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <div class="fl-page-head">
      <div>
        <h1>{{ $welcome ? "Welcome, {$user->first_name}! 🎉" : "Assalam o Alaikum, {$user->first_name} 👋" }}</h1>
        <p>{{ $welcome ? 'Your profile is ready. Finish these steps to start getting hired.' : 'Here’s what’s happening with your freelance work.' }}</p>
      </div>
      <div class="row"><a class="btn btn-outline" href="{{ $user->profile_url }}"><i class="bi bi-eye"></i>View profile</a><a class="btn btn-primary" href="{{ route('find-work') }}"><i class="bi bi-search"></i>Find work</a></div>
    </div>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if ($welcome)
      <div class="fl-start"><h2>Get started</h2><p>Three steps to your first project.</p><div class="fl-start__steps">
        <div class="fl-start__step is-done"><div class="row"><span class="fl-start__n"><i class="bi bi-check-lg"></i></span><strong>Create your profile</strong></div><p>Title, skills, rate and location added.</p><a class="link-arrow" href="{{ $user->profile_url }}">View your profile <i class="bi bi-arrow-right"></i></a></div>
        <div class="fl-start__step"><div class="row"><span class="fl-start__n">2</span><strong>Show your work</strong></div><p>Add portfolio projects and certificates. Complete profiles rank higher.</p><a class="btn btn-primary btn-sm" href="{{ route('freelancer.profile.edit') }}">Add portfolio</a></div>
        <div class="fl-start__step"><div class="row"><span class="fl-start__n">3</span><strong>Send your first proposal</strong></div><p>Find a project that matches your skills.</p><a class="btn btn-outline btn-sm" href="{{ route('find-work') }}">Find work</a></div>
      </div></div>
    @endif
    @if ($counts['offers'])<x-note icon="bi-envelope-check"><strong>You have {{ $counts['offers'] }} {{ Str::plural('offer', $counts['offers']) }} waiting for your answer.</strong> <a href="{{ route('proposals', ['tab' => 'offers']) }}">Review {{ $counts['offers'] === 1 ? 'it' : 'them' }}</a></x-note>@endif
    <div class="kpis">
      @foreach ([
        ['bi-file-earmark-text', $counts['proposals'], 'Active '.Str::plural('proposal', $counts['proposals']), 'active', false],
        ['bi-envelope-paper', $counts['invites'], Str::plural('Invitation', $counts['invites']), 'invites', false],
        ['bi-hand-thumbs-up', $counts['offers'], Str::plural('Offer', $counts['offers']).' received', 'offers', $counts['offers'] > 0],
        ['bi-kanban', $counts['contracts'], 'Active '.Str::plural('contract', $counts['contracts']), null, $counts['contracts'] > 0],
      ] as [$icon, $value, $label, $tab, $green])
        <a class="card card-hover kpi" href="{{ $tab ? route('proposals', ['tab' => $tab]) : route('workspace') }}"><span @class(['icon-box', 'icon-box--green' => $green])><i class="bi {{ $icon }}"></i></span><div><strong>{{ $value }}</strong><span>{{ $label }}</span></div></a>
      @endforeach
    </div>
    <div class="fl-layout fl-layout--right">
      <div class="stack">
        <div class="card card--flush"><div class="card__head"><h2>Active projects</h2></div>
          @forelse ($contracts as $contract)
            @include('contracts._row')
          @empty
            <x-empty icon="bi-kanban" title="No active projects yet" text="When a client accepts your bid, the project appears here."><a class="btn btn-outline btn-sm" href="{{ route('find-work') }}">Browse projects</a></x-empty>
          @endforelse
        </div>
        @if ($matches->isNotEmpty())
          <div><div class="row-between mb-4"><h2 style="font-size:var(--fs-xl);margin:0">Best matches for you</h2><a class="link-arrow" href="{{ route('find-work') }}">See all <i class="bi bi-arrow-right"></i></a></div>
            <div class="fl-feed">@foreach ($matches as $project)<x-project-card :project="$project" />@endforeach</div>
          </div>
        @endif
      </div>
      <aside class="fl-side">
        <div class="card"><h2 class="card-title tag-title"><i class="bi bi-box-seam text-primary"></i> Your services</h2>
          @if ($services)<p class="text-muted">You offer {{ $services }} {{ Str::plural('service', $services) }}. Clients can order {{ $services === 1 ? 'it' : 'them' }} at a fixed price.</p><a class="btn btn-outline btn-block btn-sm" href="{{ route('my-services') }}">Manage services</a>
          @else<p class="text-muted">Offer your work at a fixed price. Clients can order it without posting a project first.</p><a class="btn btn-primary btn-block btn-sm" href="{{ route('my-services.create') }}"><i class="bi bi-plus-lg"></i>Offer your first service</a>@endif
        </div>
        <div class="card">
          <div class="fl-complete"><div class="fl-ring" style="--p:{{ $strength['percent'] }}"><span>{{ $strength['percent'] }}%</span></div><div><strong>Profile strength</strong><p class="help mb-0">Level: {{ $strength['level'] }}. Complete profiles rank higher in search.</p></div></div>
          @if ($todo->isNotEmpty())
            <ul class="fl-strength mt-4">@foreach ($todo->take(4) as $task)<li><i class="bi bi-circle"></i>{{ $task['label'] }}<a class="fl-pts" href="{{ $task['section'] ? route('freelancer.profile.edit').'#sec-'.($task['section'] === 'photo' ? 'intro' : $task['section']) : route('find-work') }}">+{{ $task['points'] }}%</a></li>@endforeach</ul>
          @endif
          <a class="btn btn-soft btn-block btn-sm mt-4" href="{{ route('freelancer.profile.edit') }}">{{ $todo->isEmpty() ? 'Edit profile' : 'Improve profile' }}</a>
        </div>
        <div class="card"><h2 class="card-title tag-title">Earnings overview</h2>
          @forelse ($earnings as $currency => $total)
            <div class="fl-amount fl-amount--lg">{{ \App\Support\Money::format($total, $currency) }}</div>
          @empty
            <div class="fl-amount fl-amount--lg">{{ \App\Support\Money::format(0, 'PKR') }}</div>
          @endforelse
          <p class="help mb-0">Total of the milestones clients approved. Amounts are shown in the original currency of each project.</p>
        </div>
      </aside>
    </div>
  </div>
</section>
@endsection
