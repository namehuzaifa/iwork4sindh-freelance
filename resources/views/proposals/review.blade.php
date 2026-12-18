@extends('layouts.app')
@section('title', 'Review proposals')
@php
  $tabs = \App\Http\Controllers\ProjectProposalController::TABS;
  $link = fn (array $query) => route('projects.proposals', ['project' => $project] + array_filter($query + ['tab' => $tab === 'all' ? null : $tab]));
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('home') }}">Freelancing</a><i class="bi bi-chevron-right"></i><a href="{{ route('dashboard') }}">Dashboard</a><i class="bi bi-chevron-right"></i><span aria-current="page">Proposals</span></nav>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif
    <div class="fl-page-head"><div><h1 class="break-anywhere">{{ $project->title }}</h1><p>Posted {{ $project->created_at->diffForHumans() }} · {{ $project->type_label }}: <b class="fl-amount">{{ $project->budget_label }}</b> · {{ $project->duration_label }}</p></div>
      <div class="row"><a class="btn btn-outline btn-sm" href="{{ route('projects.show', $project) }}"><i class="bi bi-eye"></i>View post</a>@if ($project->isOpen())<a class="btn btn-outline btn-sm" href="{{ route('find-talent', ['cat' => $project->category?->slug]) }}"><i class="bi bi-person-plus"></i>Invite freelancers</a>@endif</div>
    </div>
    @if ($project->isHired() && $project->contract)<x-note icon="bi-person-check">You hired a freelancer for this project. <a href="{{ route('contracts.show', $project->contract) }}">Open the contract</a></x-note>
    @elseif (! $project->isOpen())<x-note icon="bi-lock" warn>This project is closed, so you cannot send offers. Open it again from your dashboard to continue hiring.</x-note>@endif
    <nav class="fl-tabbar" aria-label="Proposals">
      @foreach ($tabs as $key => $label)
        <a href="{{ route('projects.proposals', ['project' => $project, 'tab' => $key === 'all' ? null : $key]) }}" @class(['is-active' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>{{ $label }}<span class="count">{{ $counts[$key] }}</span></a>
      @endforeach
    </nav>
    @if ($proposals->isEmpty())
      <div class="card">
        @if ($tab === 'all')
          <x-empty icon="bi-inbox" title="No proposals yet" text="Freelancers who apply appear here. Invite freelancers to get proposals sooner."><a class="btn btn-primary btn-sm" href="{{ route('find-talent') }}">Invite freelancers</a></x-empty>
        @else
          <x-empty icon="bi-inbox" title="Nothing here" text="Proposals you shortlist or archive appear in these tabs." />
        @endif
      </div>
    @else
      <div class="fl-split">
        <div class="fl-split__list" aria-label="Proposals">
          @foreach ($proposals as $item)
            @php $f = $item->freelancer; @endphp
            <a @class(['fl-prop-item', 'is-active' => $item->is($current)]) href="{{ $link(['proposal' => $item->id]) }}" @if ($item->is($current)) aria-current="true" @endif>
              <x-avatar :user="$f" />
              <div style="min-width:0;flex:1"><div class="row-between" style="gap:6px"><strong>{{ $f->full_name }}</strong>@if ($item->status === 'hired')<span class="fl-status fl-status--open">Hired</span>@elseif ($item->shortlisted_at)<i class="bi bi-bookmark-star-fill text-primary" title="Shortlisted"></i>@endif</div>
                <small>{{ $f->freelancerProfile?->title }}</small><small><b class="fl-amount">{{ $item->amount_label }}</b> · {{ $item->duration_label }} · {{ $f->country_name }}</small>
                <p>{{ $item->cover_letter }}</p>@unless ($item->viewed_at)<small class="text-primary">New</small>@endunless</div>
            </a>
          @endforeach
        </div>
        <div class="fl-split__detail">
          @php $f = $current->freelancer; $offer = $current->latestOffer; @endphp
          <div class="row-between" style="align-items:flex-start;flex-wrap:wrap">
            <div class="fl-mini"><x-avatar :user="$f" size="lg" /><div><strong style="font-size:var(--fs-lg)">{{ $f->full_name }}</strong><small>{{ $f->freelancerProfile?->title }} · {{ $f->location }}</small>
              <small>{{ \App\Support\Money::format($f->freelancerProfile?->hourly_rate ?? 0, $f->freelancerProfile?->rate_currency ?? 'PKR') }}/hr profile rate · {{ $f->freelancerProfile?->level_label }}</small></div></div>
            <a class="link-arrow" href="{{ $f->profile_url }}" target="_blank" rel="noopener">Full profile <i class="bi bi-arrow-right"></i></a>
          </div>
          <div class="fl-split__actions mt-6">
            @if ($current->status === 'hired' && $project->contract)
              <a class="btn btn-primary" href="{{ route('contracts.show', $project->contract) }}"><i class="bi bi-kanban"></i>Open contract</a>
            @elseif ($project->isHired())
              <button class="btn btn-ghost" type="button" disabled>Project filled</button>
            @elseif ($offer?->isPending())
              <a class="btn btn-primary" href="{{ route('offers.show', $offer) }}"><i class="bi bi-hourglass-split"></i>Offer sent · awaiting response</a>
            @elseif ($project->isOpen())
              <a class="btn btn-primary" href="{{ route('offers.create', $current->id) }}"><i class="bi bi-hand-thumbs-up"></i>Accept bid &amp; send offer</a>
            @endif
            <form method="post" action="{{ route('proposals.shortlist', $current->id) }}">@csrf<button class="btn btn-outline" type="submit"><i class="bi {{ $current->shortlisted_at ? 'bi-bookmark-star-fill' : 'bi-bookmark-star' }}"></i>{{ $current->shortlisted_at ? 'Shortlisted' : 'Shortlist' }}</button></form>
            @if ($current->status !== 'hired')<form method="post" action="{{ route('proposals.archive', $current->id) }}">@csrf<button class="btn btn-ghost" type="submit"><i class="bi bi-archive"></i>{{ $current->archived_at ? 'Unarchive' : 'Archive' }}</button></form>@endif
          </div>
          @if ($offer?->status === \App\Models\Offer::DECLINED)<div class="note mt-6"><i class="bi bi-x-circle"></i><div>{{ $f->first_name }} declined your offer {{ $offer->responded_at?->diffForHumans() }}.@if ($offer->decline_reason) Reason: “{{ $offer->decline_reason }}”@endif You can send a new one.</div></div>@endif
          <div class="mt-8">@include('proposals._details', ['proposal' => $current])</div>
          @if ($f->freelancerProfile?->skills->isNotEmpty())
            <h3 class="mt-6" style="font-size:var(--fs-md)">Skills</h3>
            <div class="fl-skills">@foreach ($f->freelancerProfile->skills as $skill)<span class="chip chip--sm">{{ $skill->name }}</span>@endforeach</div>
          @endif
        </div>
      </div>
    @endif
  </div>
</section>
@endsection
