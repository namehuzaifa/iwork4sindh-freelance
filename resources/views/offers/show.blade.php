@extends('layouts.app')
@section('title', 'Offer')
@php
  $project = $offer->project;
  $client = $project->client;
  $f = $offer->freelancer;
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container narrow">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a><i class="bi bi-chevron-right"></i>
      @if ($isClient)<a href="{{ route('projects.proposals', $project) }}">Proposals</a>@else<a href="{{ route('proposals', ['tab' => 'offers']) }}">Proposals &amp; offers</a>@endif
      <i class="bi bi-chevron-right"></i><span aria-current="page">Offer</span></nav>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif
    <div class="fl-page-head"><div><h1 class="break-anywhere">{{ $offer->title }}</h1><p>{{ $isClient ? "Your offer to {$f->full_name}" : "Offer from {$client->display_name}" }} · sent {{ $offer->created_at->diffForHumans() }} · <span class="fl-status fl-status--{{ $offer->status_class }}">{{ $offer->status_label }}</span></p></div>
      <div class="row">
        @if ($conversation)<a class="btn btn-primary btn-sm" href="{{ route('messages.show', $conversation->id) }}"><i class="bi bi-chat-dots"></i>Message {{ $isClient ? $f->first_name : $client->display_name }}</a>@endif
        @if ($project->isVisibleTo(auth('web')->user()))<a class="btn btn-outline btn-sm" href="{{ route('projects.show', $project) }}"><i class="bi bi-eye"></i>View project</a>@endif
      </div>
    </div>

    @if ($offer->status === \App\Models\Offer::ACCEPTED && $offer->contract)
      <x-note icon="bi-check2-circle">{{ $isClient ? "{$f->first_name} accepted this offer" : 'You accepted this offer' }} {{ $offer->responded_at?->diffForHumans() }}. <a href="{{ route('contracts.show', $offer->contract) }}">Open the contract</a></x-note>
    @elseif ($offer->status === \App\Models\Offer::DECLINED)
      <x-callout tone="bad" icon="bi-x-circle" :title="$isClient ? $f->full_name.' declined this offer' : 'You declined this offer'" :meta="'Declined '.$offer->responded_at?->format('j M Y, g:i A').' · '.$offer->responded_at?->diffForHumans()">
        <div class="fl-callout__body"><strong>Reason:</strong> {{ $offer->decline_reason ?: 'No reason given.' }}</div>
        @if ($isClient && $offer->proposal?->isActive() && $project->isOpen())
          <x-slot:actions>
            <a class="btn btn-primary btn-sm" href="{{ route('projects.proposals', ['project' => $project, 'proposal' => $offer->proposal_id]) }}"><i class="bi bi-file-earmark-text"></i>Review the proposal</a>
          </x-slot:actions>
        @elseif (! $isClient)
          <p class="help mt-4 mb-0">The client can see your reason. Your proposal stays with them, and they can still accept it.</p>
        @endif
      </x-callout>
    @elseif ($offer->status === \App\Models\Offer::CLOSED)
      <x-note icon="bi-lock" warn>This offer can no longer be accepted: the project was closed or another freelancer was hired.</x-note>
    @elseif ($offer->status === \App\Models\Offer::WITHDRAWN)
      <x-note icon="bi-arrow-counterclockwise" warn>{{ $isClient ? 'You withdrew this offer.' : 'The client withdrew this offer.' }}@if ($isClient && $offer->proposal?->isActive() && $project->isOpen()) <a href="{{ route('projects.proposals', ['project' => $project, 'proposal' => $offer->proposal_id]) }}">Review the proposal</a>@endif</x-note>
    @endif

    <div class="card form-section">
      <div class="fl-parties">
        <a class="fl-mini" href="{{ $client->profile_url }}"><x-avatar :user="$client" /><div><small>Client</small><strong>{{ $client->display_name }}</strong><small>{{ $client->location }}</small></div></a>
        <i class="bi bi-arrow-left-right text-muted" aria-hidden="true"></i>
        <a class="fl-mini" href="{{ $f->profile_url }}"><x-avatar :user="$f" /><div><small>Freelancer</small><strong>{{ $f->full_name }}</strong><small>{{ $f->freelancerProfile?->title }}</small></div></a>
      </div>
    </div>
    <div class="card form-section">
      @include('offers._terms', ['terms' => $offer, 'milestones' => $offer->milestones ?? []])
      @if ($offer->message)
        <h3 class="mt-6" style="font-size:var(--fs-md)">Message</h3>
        <div class="note"><i class="bi bi-chat-left-text"></i><x-rich :value="$offer->message" /></div>
      @endif
      <div class="note mt-6"><i class="bi bi-info-circle"></i><div>{{ site('name') }} does not process payments. The agreed amount is recorded on the contract for both sides.</div></div>
    </div>

    @if ($offer->isPending())
      <div class="form-actions">
        @if ($isClient)
          <form method="post" action="{{ route('offers.withdraw', $offer->id) }}" data-confirm="Withdraw this offer? {{ $f->first_name }} will no longer be able to accept it.">@csrf<button class="btn btn-ghost" type="submit">Withdraw offer</button></form>
        @else
          <button class="btn btn-ghost" type="button" data-modal-open="declineModal">Decline</button>
          <form method="post" action="{{ route('offers.accept', $offer->id) }}" data-confirm="Accept this offer? The contract starts and the client is told." data-once>@csrf<button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-check2"></i>Accept offer</button></form>
        @endif
      </div>
    @endif
  </div>
</section>
@if ($offer->isPending() && ! $isClient)
  <x-decline-modal :action="route('offers.decline', $offer->id)" title="Decline this offer?" text="The client sees your reason. Your proposal stays with them." submit="Decline offer" />
@endif
@endsection
