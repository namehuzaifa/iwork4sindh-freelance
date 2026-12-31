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
      <div class="row"><a class="btn btn-outline btn-sm" href="{{ route('projects.show', $project) }}"><i class="bi bi-eye"></i>View post</a>@if ($project->isOpen() && ! $project->isReserved())<a class="btn btn-outline btn-sm" href="{{ route('find-talent', ['cat' => $project->category?->slug]) }}"><i class="bi bi-person-plus"></i>Invite freelancers</a>@endif</div>
    </div>
    @if ($project->isHired() && $project->contract)<x-note icon="bi-person-check">You hired a freelancer for this project. <a href="{{ route('contracts.show', $project->contract) }}">Open the contract</a></x-note>
    @elseif (! $project->isOpen())<x-note icon="bi-lock" warn>This project is closed, so you cannot hire. Open it again from your dashboard to continue hiring.</x-note>@endif
    <nav class="fl-tabbar" aria-label="Proposals">
      @foreach ($tabs as $key => $label)
        <a href="{{ route('projects.proposals', ['project' => $project, 'tab' => $key === 'all' ? null : $key]) }}" @class(['is-active' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>{{ $label }}<span class="count">{{ $counts[$key] }}</span></a>
      @endforeach
    </nav>
    @if ($proposals->isEmpty())
      <div class="card">
        @if ($tab === 'all' && $project->isReserved())
          <x-empty icon="bi-hourglass-split" title="No answer yet" :text="'You ordered this from '.$project->forFreelancer->full_name.'. The answer appears here.'"><a class="btn btn-outline btn-sm" href="{{ route('projects.show', $project) }}">View your order</a></x-empty>
        @elseif ($tab === 'all')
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
              <div style="min-width:0;flex:1"><div class="row-between" style="gap:6px"><strong>{{ $f->full_name }}</strong>@if ($item->status === 'hired')<span class="fl-status fl-status--open">Hired</span>@elseif ($item->latestOffer?->isPending())<span class="fl-status fl-status--review">Offer sent</span>@elseif ($item->shortlisted_at)<i class="bi bi-bookmark-star-fill text-primary" title="Shortlisted"></i>@endif</div>
                <small>{{ $f->freelancerProfile?->title }}</small><small><b class="fl-amount">{{ $item->amount_label }}</b> · {{ $item->duration_label }} · {{ $f->country_name }}</small>
                <p>{{ \App\Support\RichText::excerpt($item->cover_letter, 300) }}</p>@unless ($item->viewed_at)<small class="text-primary">New</small>@endunless</div>
            </a>
          @endforeach
        </div>
        <div class="fl-split__detail">
          @php
            $f = $current->freelancer;
            $offer = $current->latestOffer; // an offer sent before bids were accepted directly
            $open = $project->isOpen() && $current->isActive() && ! $offer?->isPending();
            $canHire = $open && ! $unverified; // both identities have to be verified, when the owner asks for it
          @endphp
          <div class="row-between" style="align-items:flex-start;flex-wrap:wrap">
            <div class="fl-mini"><x-avatar :user="$f" size="lg" /><div><strong style="font-size:var(--fs-lg)">{{ $f->full_name }}</strong><small>{{ $f->freelancerProfile?->title }} · {{ $f->location }}</small>
              <small>{{ \App\Support\Money::format($f->freelancerProfile?->hourly_rate ?? 0, $f->freelancerProfile?->rate_currency ?? 'PKR') }}/hr profile rate · {{ $f->freelancerProfile?->level_label }}</small></div></div>
            <a class="link-arrow" href="{{ $f->profile_url }}" target="_blank" rel="noopener">Full profile <i class="bi bi-arrow-right"></i></a>
          </div>
          @if ($f->freelancerProfile)<div class="row mt-4" style="gap:var(--s-3);flex-wrap:wrap"><x-freelancer-stats :profile="$f->freelancerProfile" :rate="false" /><x-freelancer-badge :profile="$f->freelancerProfile" /><x-identity-badge :user="$f" /></div>@endif
          <div class="fl-split__actions mt-6">
            @if ($current->status === 'hired' && $project->contract)
              <a class="btn btn-primary" href="{{ route('contracts.show', $project->contract) }}"><i class="bi bi-kanban"></i>Open contract</a>
            @elseif ($project->isHired())
              <button class="btn btn-ghost" type="button" disabled>Project filled</button>
            @elseif ($offer?->isPending())
              <a class="btn btn-primary" href="{{ route('offers.show', $offer) }}"><i class="bi bi-hourglass-split"></i>Offer sent · awaiting response</a>
            @elseif ($canHire)
              <button class="btn btn-primary" type="button" data-modal-open="acceptModal"><i class="bi bi-check2-circle"></i>Accept bid</button>
            @elseif ($open)
              <button class="btn btn-primary" type="button" disabled><i class="bi bi-check2-circle"></i>Accept bid</button>
            @endif
            @if ($chat)<a class="btn btn-outline" href="{{ route('messages.show', $chat->id) }}"><i class="bi bi-chat-dots"></i>Message</a>@endif
            <form method="post" action="{{ route('proposals.shortlist', $current->id) }}">@csrf<button class="btn btn-outline" type="submit"><i class="bi {{ $current->shortlisted_at ? 'bi-bookmark-star-fill' : 'bi-bookmark-star' }}"></i>{{ $current->shortlisted_at ? 'Shortlisted' : 'Shortlist' }}</button></form>
            @if ($current->status !== 'hired')<form method="post" action="{{ route('proposals.archive', $current->id) }}">@csrf<button class="btn btn-ghost" type="submit"><i class="bi bi-archive"></i>{{ $current->archived_at ? 'Unarchive' : 'Archive' }}</button></form>@endif
          </div>
          @if ($open && $unverified === 'client')
            <x-callout class="mt-6" tone="warn" icon="bi-shield-exclamation" title="Verify your identity to accept a bid">
              <p class="mb-0 mt-2">{{ \App\Support\Identity::state($project->client) === 'pending' ? 'Our team is checking your documents. We will tell you as soon as you can hire.' : 'It takes about 5 minutes. A contract starts only between two verified people.' }}</p>
              <x-slot:actions><a class="btn btn-primary btn-sm" href="{{ route('identity') }}">{{ \App\Support\Identity::state($project->client) === 'pending' ? 'View status' : 'Verify identity' }}</a></x-slot:actions>
            </x-callout>
          @elseif ($open && $unverified === 'freelancer')
            <x-callout class="mt-6" icon="bi-hourglass-split" :title="$f->first_name.'’s identity is not verified yet'">
              <p class="mb-0 mt-2">You can accept this bid as soon as it is. Shortlist it to find it again quickly.</p>
              @if (\App\Support\Identity::state($f) !== 'pending')<x-slot:actions><form method="post" action="{{ route('proposals.ask-identity', $current->id) }}">@csrf<button class="btn btn-outline btn-sm" type="submit"><i class="bi bi-bell"></i>Tell {{ $f->first_name }} I want to accept</button></form></x-slot:actions> @endif
            </x-callout>
          @endif
          @if ($canHire)<p class="help mt-4 mb-0"><i class="bi bi-info-circle"></i> Accepting starts the contract on {{ $f->first_name }}’s terms below, and your chat with {{ $f->first_name }} opens then. {{ $f->first_name }} can change the bid until you accept it.</p>@endif
          <div class="mt-8">@include('proposals._details', ['proposal' => $current])</div>
          @if ($f->freelancerProfile?->skills->isNotEmpty())
            <h3 class="mt-6" style="font-size:var(--fs-md)">Skills</h3>
            <div class="fl-skills">@foreach ($f->freelancerProfile->skills as $skill)<span class="chip chip--sm">{{ $skill->name }}</span>@endforeach</div>
          @endif
        </div>
      </div>
      @if ($canHire)
        @php $hourly = $project->budget_type === 'hourly'; @endphp
        <div class="modal" id="acceptModal" hidden role="dialog" aria-modal="true" aria-labelledby="acTitle">
          <div class="modal__box">
            <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
            <h2 id="acTitle">Accept {{ $f->first_name }}’s bid?</h2>
            <p class="text-muted">The contract starts right away with these terms. {{ $f->first_name }} is told and can begin the work.</p>
            <div class="fl-review-box"><dl>
              <dt>Freelancer</dt><dd>{{ $f->full_name }}</dd>
              <dt>{{ $hourly ? 'Hourly rate' : 'Fixed price' }}</dt><dd><b class="fl-amount">{{ $current->amount_label }}</b>@if ($hourly) · up to {{ $project->weeklyLimit() }} hours/week, as in your post @endif</dd>
              @unless ($hourly)
                <dt>Payment</dt><dd>@if ($current->milestones)<ol class="fl-ac-ms">@foreach ($current->milestones as $m)<li>{{ $m['title'] }} · <b>{{ \App\Support\Money::format($m['amount'], $current->currency) }}</b></li>@endforeach</ol>@else One payment when the project is done @endif</dd>
              @endunless
              <dt>Duration</dt><dd>{{ $current->duration_label }}</dd>
              <dt>Starts</dt><dd>{{ $current->start_date->lte(today()) ? 'Today' : $current->start_date->format('j M Y') }}</dd>
              <dt>Scope</dt><dd>Your project post</dd>
            </dl></div>
            <div class="note mt-4"><i class="bi bi-info-circle"></i><div>{{ site('name') }} does not process payments. The agreed amount is recorded on the contract for both sides. By accepting you agree to the <a href="{{ route('terms') }}" target="_blank">Terms</a>.</div></div>
            <form class="mt-6" method="post" action="{{ route('proposals.accept', $current->id) }}" data-once data-keep>
              @csrf
              <input type="hidden" name="terms" value="{{ $current->termsKey() }}">
              <h3 style="font-size:var(--fs-md)">Undertaking</h3>
              <p class="help mb-4">{{ $current->undertaking ? "{$f->first_name} signed this undertaking with the bid. Read it and sign it too." : "Both sides sign this undertaking. {$f->first_name} is asked to sign it on the contract page." }}</p>
              <x-undertaking />
              <div class="form-actions"><button class="btn btn-ghost" type="button" data-modal-close>Cancel</button><button class="btn btn-primary" type="submit"><i class="bi bi-pen"></i>Sign &amp; start contract</button></div>
            </form>
          </div>
        </div>
      @endif
    @endif
  </div>
</section>
@endsection
