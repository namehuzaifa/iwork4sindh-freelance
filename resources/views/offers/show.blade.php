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
      <div class="row"><a class="btn btn-outline btn-sm" href="{{ route('projects.show', $project) }}"><i class="bi bi-eye"></i>View project</a></div>
    </div>

    @if ($offer->status === \App\Models\Offer::ACCEPTED && $offer->contract)
      <x-note icon="bi-check2-circle">{{ $isClient ? "{$f->first_name} accepted this offer" : 'You accepted this offer' }} {{ $offer->responded_at?->diffForHumans() }}. <a href="{{ route('contracts.show', $offer->contract) }}">Open the contract</a></x-note>
    @elseif ($offer->status === \App\Models\Offer::DECLINED)
      <x-note icon="bi-x-circle" warn>{{ $isClient ? "{$f->first_name} declined this offer" : 'You declined this offer' }} {{ $offer->responded_at?->diffForHumans() }}.@if ($offer->decline_reason) Reason: “{{ $offer->decline_reason }}”@endif</x-note>
    @elseif ($offer->status === \App\Models\Offer::CLOSED)
      <x-note icon="bi-lock" warn>This offer can no longer be accepted: the project was closed or another freelancer was hired.</x-note>
    @elseif ($offer->status === \App\Models\Offer::WITHDRAWN)
      <x-note icon="bi-arrow-counterclockwise" warn>{{ $isClient ? 'You withdrew this offer.' : 'The client withdrew this offer.' }}</x-note>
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
        <div class="note"><i class="bi bi-chat-left-text"></i><div class="pre-line break-anywhere">{{ $offer->message }}</div></div>
      @endif
      <div class="note mt-6"><i class="bi bi-info-circle"></i><div>iWork4Sindh does not process payments. The agreed amount is recorded on the contract for both sides.</div></div>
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
  <div class="modal" id="declineModal" hidden role="dialog" aria-modal="true" aria-labelledby="dcTitle">
    <div class="modal__box">
      <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
      <h2 id="dcTitle">Decline this offer?</h2><p class="text-muted">The client can see your reason and send you a new offer.</p>
      <form method="post" action="{{ route('offers.decline', $offer->id) }}" data-once>
        @csrf
        <div class="field"><label class="label" for="dcReason">Reason <span class="help">(optional)</span></label><textarea class="textarea" id="dcReason" name="reason" rows="3" maxlength="300" placeholder="e.g. The timeline is too short for me"></textarea></div>
        <div class="form-actions"><button class="btn btn-ghost" type="button" data-modal-close>Cancel</button><button class="btn btn-primary" type="submit">Decline offer</button></div>
      </form>
    </div>
  </div>
@endif
@endsection
