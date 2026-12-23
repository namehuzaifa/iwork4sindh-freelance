@extends('layouts.app')
@section('title', 'Proposals')
@section('content')
<section class="fl-wrap">
  <div class="container">
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif
    <div class="fl-page-head"><div><h1>Proposals</h1><p>Invitations to apply and proposals you’ve sent. Clients hire you by accepting your bid.</p></div><a class="btn btn-primary btn-sm" href="{{ route('find-work') }}"><i class="bi bi-search"></i>Find work</a></div>
    <div class="card card--flush" data-tabset>
      <div class="fl-tabbar" style="padding-inline:var(--s-6);margin-bottom:0" role="tablist">
        @foreach ($tabs as $key => $label)
          <button type="button" role="tab" data-tab="{{ $key }}" @class(['is-active' => $tab === $key]) aria-selected="{{ $tab === $key ? 'true' : 'false' }}">{{ $label }}<span class="count">{{ $lists[$key]->count() }}</span></button>
        @endforeach
      </div>

      <div data-panel="offers" @if ($tab !== 'offers') hidden @endif>
        @forelse ($lists['offers'] as $offer)
          <x-work-row :project="$offer->project" status="Offer received" tone="open" :href="route('offers.show', $offer)">
            <x-slot:meta><span>Offer: <b class="fl-amount">{{ $offer->amount_label }}</b></span><span>Sent {{ $offer->created_at->diffForHumans() }}</span></x-slot:meta>
            <x-slot:actions><a class="btn btn-primary btn-sm" href="{{ route('offers.show', $offer) }}"><i class="bi bi-eye"></i>Review offer</a></x-slot:actions>
          </x-work-row>
        @empty
          <x-empty title="No offers yet" text="When a client sends you an offer, it appears here." />
        @endforelse
      </div>

      <div data-panel="invites" @if ($tab !== 'invites') hidden @endif>
        @forelse ($lists['invites'] as $invitation)
          @php $order = $invitation->project->isReserved(); @endphp
          <x-work-row :project="$invitation->project" :status="$order ? 'Order' : 'Invitation'" :tone="$order ? 'open' : 'progress'">
            <x-slot:meta><span>{{ $order ? 'Total' : 'Budget' }}: <b class="fl-amount">{{ $invitation->project->budget_label }}</b></span><span>{{ $order ? 'Ordered' : 'Invited' }} {{ $invitation->created_at->diffForHumans() }}</span></x-slot:meta>
            @if ($invitation->message)<p class="help mt-2 mb-0">“{{ \App\Support\RichText::excerpt($invitation->message, 300) }}”</p>@endif
            <x-slot:actions>
              @if ($order)
                <a class="btn btn-primary btn-sm" href="{{ route('projects.show', $invitation->project) }}">Answer the order</a>
              @else
                <form method="post" action="{{ route('invitations.decline', $invitation->id) }}" data-confirm="Decline this invitation?">@csrf<button class="btn btn-ghost btn-sm" type="submit">Decline</button></form>
                <a class="btn btn-soft btn-sm" href="{{ route('proposals.create', $invitation->project) }}">Send proposal</a>
              @endif
            </x-slot:actions>
          </x-work-row>
        @empty
          <x-empty title="No invitations yet" text="Clients can invite you after viewing your profile. A complete profile gets more invitations."><a class="btn btn-outline btn-sm" href="{{ route('freelancer.profile.edit') }}">Improve my profile</a></x-empty>
        @endforelse
      </div>

      <div data-panel="active" @if ($tab !== 'active') hidden @endif>
        @forelse ($lists['active'] as $proposal)
          @php
            [$label, $tone] = match (true) {
                $proposal->latestOffer?->isPending() => ['Offer received', 'open'],
                (bool) $proposal->viewed_at => ['Viewed by client', 'review'],
                default => ['Submitted', 'draft'],
            };
          @endphp
          <x-work-row :project="$proposal->project" :status="$label" :tone="$tone">
            <x-slot:meta><span>Your bid: <b class="fl-amount">{{ $proposal->amount_label }}</b></span><span>Submitted {{ $proposal->created_at->diffForHumans() }}</span></x-slot:meta>
            <x-slot:actions>
              @if ($proposal->latestOffer?->isPending())<a class="btn btn-primary btn-sm" href="{{ route('offers.show', $proposal->latestOffer) }}">Review offer</a>
              @else<button class="btn btn-ghost btn-sm" type="button" data-modal-open="withdrawModal" data-action="{{ route('proposals.withdraw', $proposal->id) }}">Withdraw</button>@endif
              <a class="btn btn-outline btn-sm" href="{{ route('proposals.show', $proposal->id) }}">View proposal</a>
            </x-slot:actions>
          </x-work-row>
        @empty
          <x-empty title="No active proposals" text="Find a project and send your first proposal."><a class="btn btn-outline btn-sm" href="{{ route('find-work') }}">Find work</a></x-empty>
        @endforelse
      </div>

      <div data-panel="archived" @if ($tab !== 'archived') hidden @endif>
        @forelse ($lists['archived'] as $proposal)
          @php
            $project = $proposal->project;
            $contract = $proposal->status === \App\Models\Proposal::HIRED ? $proposal->latestOffer?->contract : null;
            [$label, $tone, $when] = match (true) {
                $proposal->status === \App\Models\Proposal::WITHDRAWN => ['Withdrawn', 'done', 'Withdrawn '.$proposal->withdrawn_at->diffForHumans()],
                $proposal->status === \App\Models\Proposal::HIRED => ['Hired', 'open', 'Submitted '.$proposal->created_at->diffForHumans()],
                $project->isHired() => ['Project filled', 'done', 'Another freelancer was hired'],
                $project->isRemoved() => ['Project removed', 'done', 'Removed by our team'],
                default => ['Project closed', 'done', 'The client closed the project'],
            };
          @endphp
          <x-work-row :project="$project" :status="$label" :tone="$tone" :href="route('proposals.show', $proposal->id)">
            <x-slot:meta><span>Your bid: <b class="fl-amount">{{ $proposal->amount_label }}</b></span><span>{{ $when }}</span></x-slot:meta>
            <x-slot:actions>
              @if ($contract)<a class="btn btn-soft btn-sm" href="{{ route('contracts.show', $contract) }}"><i class="bi bi-kanban"></i>Open contract</a>@endif
              <a class="btn btn-ghost btn-sm" href="{{ route('proposals.show', $proposal->id) }}">View proposal</a>
            </x-slot:actions>
          </x-work-row>
        @empty
          <x-empty title="Nothing archived" text="Withdrawn proposals and proposals for closed projects appear here." />
        @endforelse
      </div>
    </div>
  </div>
</section>
<div class="modal" id="withdrawModal" hidden role="dialog" aria-modal="true" aria-labelledby="wdTitle">
  <div class="modal__box">
    <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <h2 id="wdTitle">Withdraw proposal?</h2><p class="text-muted">The client will no longer see your proposal. You can send a new one later while the project is open.</p>
    <form method="post" action="" data-once>
      @csrf
      <div class="field"><label class="label" for="wdReason">Reason</label><select class="select" id="wdReason" name="reason">@foreach (config('marketplace.withdraw_reasons') as $reason)<option>{{ $reason }}</option>@endforeach</select></div>
      <div class="form-actions"><button class="btn btn-ghost" type="button" data-modal-close>Cancel</button><button class="btn btn-primary" type="submit">Withdraw</button></div>
    </form>
  </div>
</div>
@endsection
