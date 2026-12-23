@extends('layouts.app')
@section('title', 'Your proposal')
@php
  $project = $proposal->project;
  $offer = $proposal->latestOffer;
  [$label, $tone] = match (true) {
      $proposal->status === \App\Models\Proposal::WITHDRAWN => ['Withdrawn', 'done'],
      $proposal->status === \App\Models\Proposal::HIRED => ['Hired', 'open'],
      ! $project->isOpen() => [$project->isHired() ? 'Project filled' : 'Project closed', 'done'],
      (bool) $offer?->isPending() => ['Offer received', 'open'],
      (bool) $proposal->viewed_at => ['Viewed by client', 'review'],
      default => ['Submitted', 'draft'],
  };
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container narrow">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a><i class="bi bi-chevron-right"></i><a href="{{ route('proposals') }}">Proposals</a><i class="bi bi-chevron-right"></i><span aria-current="page">Your proposal</span></nav>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif
    <div class="fl-page-head"><div><h1 class="break-anywhere">{{ $project->title }}</h1><p>Your proposal to {{ $project->client->display_name }} · <span class="fl-status fl-status--{{ $tone }}">{{ $label }}</span></p></div>
      <div class="row">
        @if ($project->isVisibleTo(auth('web')->user()))<a class="btn btn-outline btn-sm" href="{{ route('projects.show', $project) }}"><i class="bi bi-eye"></i>View project</a>@endif
        @if ($offer?->isPending())<a class="btn btn-primary btn-sm" href="{{ route('offers.show', $offer) }}">Review offer</a>
        @elseif ($proposal->status === \App\Models\Proposal::HIRED && $offer?->contract)<a class="btn btn-primary btn-sm" href="{{ route('contracts.show', $offer->contract) }}"><i class="bi bi-kanban"></i>Open contract</a>
        @elseif ($proposal->isActive() && $project->isOpen())<a class="btn btn-primary btn-sm" href="{{ route('proposals.edit', $proposal->id) }}"><i class="bi bi-pencil-square"></i>Change terms</a><button class="btn btn-ghost btn-sm" type="button" data-modal-open="withdrawModal">Withdraw</button>@endif
      </div>
    </div>
    @if ($proposal->status === \App\Models\Proposal::WITHDRAWN)<x-note icon="bi-archive" warn>You withdrew this proposal {{ $proposal->withdrawn_at->diffForHumans() }} ({{ $proposal->withdraw_reason }}). The client no longer sees it.@if ($project->isOpen()) <a href="{{ route('proposals.create', $project) }}">Send a new proposal</a>@endif</x-note>@endif
    @if ($proposal->isActive() && $project->isOpen() && ! $offer?->isPending())<x-note icon="bi-info-circle">The client can accept your bid at any time, and the contract starts with these terms. Until then you can <a href="{{ route('proposals.edit', $proposal->id) }}">change your terms</a>.</x-note>@endif
    <div class="card form-section">@include('proposals._details')</div>
  </div>
</section>
@if ($proposal->isActive())
  <div class="modal" id="withdrawModal" hidden role="dialog" aria-modal="true" aria-labelledby="wdTitle">
    <div class="modal__box">
      <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
      <h2 id="wdTitle">Withdraw proposal?</h2><p class="text-muted">The client will no longer see your proposal. You can send a new one later while the project is open.</p>
      <form method="post" action="{{ route('proposals.withdraw', $proposal->id) }}" data-once>
        @csrf
        <div class="field"><label class="label" for="wdReason">Reason</label><select class="select" id="wdReason" name="reason">@foreach (config('marketplace.withdraw_reasons') as $reason)<option>{{ $reason }}</option>@endforeach</select></div>
        <div class="form-actions"><button class="btn btn-ghost" type="button" data-modal-close>Cancel</button><button class="btn btn-primary" type="submit">Withdraw</button></div>
      </form>
    </div>
  </div>
@endif
@endsection
