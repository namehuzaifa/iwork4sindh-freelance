@extends('layouts.app')
@section('title', $project->title)
@section('description', \App\Support\RichText::excerpt($project->description, 155))
@php
  \App\Support\Seo::with([
      'title' => $project->title, 'about' => \App\Support\RichText::excerpt($project->description, 155), 'category' => $project->category?->name,
      'budget' => $project->budget_label, 'location' => $project->talent_label,
  ]);
  $me = auth()->user();
  $reserved = $project->isReserved(); // ordered from a service: only the client and that freelancer see it
  [$orderState, $orderInvitation, $orderBid] = $order ?? [null, null, null];
  $seller = $project->forFreelancer;
  [$statusLabel, $statusClass] = match (true) {
      $project->isRemoved() => ['Removed by our team', 'bad'],
      $project->isOpen() && in_array($orderState, ['declined', 'withdrawn'], true) => ['Order not taken', 'bad'],
      $project->isOpen() && $reserved => $orderState === 'answered' || $myProposal ? ['Order answered', 'open'] : ['Order waiting for an answer', 'review'],
      $project->isOpen() => ['Open for proposals', 'open'],
      $project->isHired() => ['Freelancer hired', 'progress'],
      default => ['Closed', 'done'],
  };
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb">@if ($reserved)<a href="{{ route('dashboard') }}">Dashboard</a>@else<a href="{{ route('home') }}">Freelancing</a><i class="bi bi-chevron-right"></i><a href="{{ route('find-work') }}">Find Work</a>@endif<i class="bi bi-chevron-right"></i><span aria-current="page">{{ $reserved ? 'Order' : 'Project details' }}</span></nav>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif
    @if ($invitation && $reserved && $project->isOpen())<x-note icon="bi-bag-check"><strong>{{ $client->display_name }} ordered your service.</strong> Read what they need, then confirm the price and the date.</x-note>
    @elseif ($invitation && $project->isOpen())<x-note icon="bi-envelope-paper"><strong>{{ $client->display_name }} invited you to send a proposal.</strong>@if ($invitation->message) “{{ \App\Support\RichText::excerpt($invitation->message, 200) }}”@endif</x-note>@endif
    @if ($project->isRemoved())<x-note icon="bi-exclamation-triangle" warn><strong>Only you can see this project.</strong> Our team removed it. Reason: {{ $project->removed_reason }} <a href="{{ route('contact') }}">Contact us</a> if you think this is a mistake.</x-note>@endif
    <div class="fl-layout fl-layout--right">
      <article class="card card--flush">
        <div class="fl-section">
          <div class="row-between"><span class="fl-pcard__posted">{{ $reserved ? 'Ordered' : 'Posted' }} {{ $project->created_at->diffForHumans() }}</span><span class="fl-status fl-status--{{ $statusClass }}">{{ $statusLabel }}</span></div>
          <h1 class="mt-4 break-anywhere" style="font-size:var(--fs-3xl)">{{ $project->title }}</h1>
          <div class="row" style="flex-wrap:wrap;gap:8px"><a class="badge" href="{{ route('find-work', ['cat' => $project->category->slug]) }}">{{ $project->category->name }}</a>@unless ($reserved)<span class="badge badge-gray">Talent: {{ $project->talent_label }}</span>@endunless @if ($project->is_featured)<span class="fl-feat"><i class="bi bi-lightning-charge-fill"></i>Featured</span>@endif</div>
        </div>
        @if ($project->package)<div class="fl-section"><x-ordered-package :project="$project" /></div>@endif
        @if (! $project->package || (! $reserved && $project->isOpen()))<div class="fl-section"><div class="fl-facts">
          @foreach ([
            ['bi-bounding-box', "{$project->size_label} project", 'Project size'],
            ['bi-bar-chart', $project->level_label, 'Experience level'],
            ['bi-calendar3', $project->duration_label, 'Project length'],
            ['bi-clock', $project->commitment_label, 'Weekly commitment'],
          ] as [$icon, $value, $label])
            <div class="fl-fact"><i class="bi {{ $icon }}"></i><div><strong>{{ $value }}</strong><span>{{ $label }}</span></div></div>
          @endforeach
        </div></div>@endif
        <div class="fl-section prose"><h2>{{ $reserved ? ($own ? 'What you need' : 'What the client needs') : 'About the project' }}</h2><x-rich :value="$project->description" /></div>
        @if ($project->skills->isNotEmpty())<div class="fl-section"><h2>Skills and expertise</h2><div class="fl-skills">@foreach ($project->skills as $skill)<a class="chip chip--sm" href="{{ route('find-work', ['q' => $skill->name]) }}">{{ $skill->name }}</a>@endforeach</div></div>@endif
        @if ($project->attachments->isNotEmpty())
          <div class="fl-section"><h2>Attachments</h2><div class="fl-files">
            @foreach ($project->attachments as $file)
              <x-file-card :file="$file" :locked="! $me" />
            @endforeach
          </div></div>
        @endif
        @if ($project->screening_question)<div class="fl-section"><h2>Screening question</h2><ul class="fl-qa"><li><i class="bi bi-question-circle"></i><span class="break-anywhere">{{ $project->screening_question }}</span></li></ul></div>@endif
      </article>
      <aside class="fl-side">
        <div class="card"><span class="help">{{ $reserved ? 'Order total' : ($project->budget_type === 'hourly' ? 'Hourly rate' : 'Fixed-price budget') }}</span><div class="fl-amount fl-amount--lg">{{ $project->budget_label }}</div>
          @if ($reserved)<p class="help mt-2 mb-0"><i class="bi bi-clock"></i> Delivery in {{ \App\Models\Service::daysLabel($project->duration_days) }} · No platform fee</p>
          @else<p class="help mt-2 mb-0"><i class="bi bi-people"></i> Proposals: <b>{{ number_format($proposalCount) }}</b></p>@endif
          <div class="form-stack mt-4">
            @if ($own)
              @if ($project->isHired())
                @if ($project->contract)<a class="btn btn-primary btn-lg btn-block" href="{{ route('contracts.show', $project->contract) }}"><i class="bi bi-kanban"></i>Open contract</a>@endif
                <a class="btn btn-outline btn-block" href="{{ route('projects.proposals', $project) }}">View proposals</a>
              @elseif ($order)
                @if ($orderState === 'answered')
                  <a class="btn btn-primary btn-lg btn-block" href="{{ route('projects.proposals', $project) }}"><i class="bi bi-envelope-check"></i>Review {{ $seller->first_name }}’s answer</a>
                @else
                  @if ($orderState === 'waiting')<div class="note"><i class="bi bi-hourglass-split"></i><div><strong>Waiting for {{ $seller->first_name }}.</strong> They were told {{ $project->created_at->diffForHumans() }}. You get a notice when they answer.</div></div>
                  @elseif ($orderState === 'withdrawn')<x-callout tone="bad" icon="bi-arrow-counterclockwise" :title="$seller->first_name.' took the answer back'"><p class="mb-0 break-anywhere">@if ($orderBid->withdraw_reason)Reason: {{ $orderBid->withdraw_reason }}<br>@endif You can let other freelancers send bids for this work.</p></x-callout>
                  @else<x-callout tone="bad" icon="bi-x-circle" :title="$seller->first_name.' cannot take this order'"><p class="mb-0 break-anywhere">@if ($orderInvitation?->decline_reason)Reason: {{ $orderInvitation->decline_reason }}<br>@endif You can let other freelancers send bids for this work.</p></x-callout>@endif
                  <form method="post" action="{{ route('projects.open', $project) }}" data-confirm="Open this to all freelancers? Everyone can find it as a project and send you a bid.">@csrf<button class="btn {{ $orderState === 'waiting' ? 'btn-outline' : 'btn-primary btn-lg' }} btn-block" type="submit"><i class="bi bi-people"></i>Open to all freelancers</button></form>
                @endif
                <form method="post" action="{{ route('projects.close', $project) }}" data-confirm="Cancel this order? {{ $seller->first_name }} can no longer answer it.">@csrf<button class="btn btn-ghost btn-block" type="submit">Cancel order</button></form>
              @elseif ($reserved && ! $project->isRemoved())
                <div class="note"><i class="bi bi-lock"></i><div>You cancelled this order.</div></div>
                @if ($project->service?->isActive())<a class="btn btn-outline btn-block" href="{{ $project->service->url }}">View the service</a>@endif
              @elseif (! $project->isRemoved())
                <a class="btn btn-primary btn-lg btn-block" href="{{ route('projects.proposals', $project) }}"><i class="bi bi-envelope-paper"></i>Review proposals ({{ $proposalCount }})</a>
                <a class="btn btn-outline btn-block" href="{{ route('projects.edit', $project) }}"><i class="bi bi-pencil"></i>Edit project</a>
                @if ($project->isOpen())
                  <a class="btn btn-ghost btn-block" href="{{ route('find-talent', ['cat' => $project->category->slug] + ($project->talent_scope === \App\Models\Project::PAKISTAN_ONLY ? ['country' => 'PK'] : [])) }}"><i class="bi bi-person-plus"></i>Invite freelancers</a>
                  <form method="post" action="{{ route('projects.close', $project) }}" data-confirm="Close this project? Freelancers will no longer find it, and you cannot accept bids while it is closed. You can open it again later.">@csrf<button class="btn btn-ghost btn-block" type="submit">Close project</button></form>
                @else
                  <form method="post" action="{{ route('projects.reopen', $project) }}">@csrf<button class="btn btn-outline btn-block" type="submit">Open again</button></form>
                @endif
              @endif
            @elseif ($myProposal)
              <div class="note"><i class="bi bi-send-check"></i><div>You {{ $reserved ? 'answered this order' : 'sent a proposal' }} {{ $myProposal->created_at->diffForHumans() }}: {{ $myProposal->amount_label }}.</div></div>
              <a class="btn btn-primary btn-lg btn-block" href="{{ route('proposals.show', $myProposal->id) }}">View your {{ $reserved ? 'answer' : 'proposal' }}</a>
            @elseif (! $project->isOpen())
              <div class="note"><i class="bi bi-lock"></i><div>{{ $reserved ? 'The client cancelled this order.' : 'This project is no longer accepting proposals.' }}</div></div>
              @if ($me?->isFreelancer() && $me->hasSaved($project))<button class="btn btn-outline btn-block is-on" type="button" data-save="{{ route('projects.save', $project) }}" aria-pressed="true"><i class="bi bi-heart-fill"></i><span data-save-text>Saved</span></button>@endif
            @elseif (! $me)
              <a class="btn btn-primary btn-lg btn-block" href="{{ route('proposals.create', $project->slug) }}">Log in to apply</a>
              <p class="text-muted text-center mb-0">New here? <a href="{{ route('signup', ['role' => 'freelancer']) }}">Create a free profile</a></p>
            @elseif ($reserved)
              @unless ($invitation)<div class="note"><i class="bi bi-info-circle"></i><div>You said no to this order. You can still take it while the client has not opened it to others.</div></div>@endunless
              <a class="btn btn-primary btn-lg btn-block" href="{{ route('proposals.create', $project->slug) }}"><i class="bi bi-check2-circle"></i>Take the order</a>
              @if ($invitation)<button class="btn btn-ghost btn-block" type="button" data-modal-open="declineModal">Decline</button>@endif
              <p class="help text-center mb-0">You can still change the price and the date before you send your answer.</p>
            @elseif ($me->isFreelancer())
              <a class="btn btn-primary btn-lg btn-block" href="{{ route('proposals.create', $project->slug) }}">Submit a proposal</a>
              @php $saved = $me->hasSaved($project); @endphp
              <button @class(['btn btn-outline btn-block', 'is-on' => $saved]) type="button" data-save="{{ route('projects.save', $project) }}" aria-pressed="{{ $saved ? 'true' : 'false' }}"><i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}"></i><span data-save-text>{{ $saved ? 'Saved' : 'Save project' }}</span></button>
            @else
              <div class="note"><i class="bi bi-info-circle"></i><div>You’re signed in as a client. Only freelancer accounts can apply.</div></div>
              <a class="btn btn-outline btn-block" href="{{ route('post-project') }}">Post a similar project</a>
            @endif
          </div>
        </div>
        @unless ($own && $reserved)<div class="card"><h2 class="card-title tag-title">About the client</h2>
          <a class="fl-mini mb-4" href="{{ $client->profile_url }}"><x-avatar :user="$client" /><div><strong>{{ $client->display_name }}</strong><small>View profile and reviews</small></div></a>
          <x-client-facts :client="$client" />
        </div>@endunless
        @if ($own && $reserved && $seller)
          <div class="card"><h2 class="card-title tag-title">Your freelancer</h2>
            <a class="fl-mini" href="{{ $seller->profile_url }}"><x-avatar :user="$seller" /><div><strong>{{ $seller->full_name }}</strong><small>{{ $seller->freelancerProfile?->title }}</small></div></a></div>
        @endif
        @if ($project->isOpen() && ! $reserved)<div class="card"><x-copy-link label="Project link" :url="route('projects.show', $project)" /></div>@endif
      </aside>
    </div>
    @if ($similar->isNotEmpty())
      <div class="section-head mt-8" style="margin-bottom:var(--s-5)"><div><h2>{{ $similar->first()->category_id === $project->category_id ? 'Similar projects' : 'More projects' }}</h2></div></div>
      <div class="grid grid-2">@foreach ($similar as $item)<x-project-card :project="$item" />@endforeach</div>
    @endif
  </div>
</section>
@if ($reserved && $invitation && $project->isOpen())
  <x-decline-modal :action="route('invitations.decline', $invitation->id)" title="Decline this order?" text="{{ $client->display_name }} sees your reason and can ask another freelancer." submit="Decline order" example="e.g. I am busy until 10 January" />
@endif
@endsection
