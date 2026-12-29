@extends('layouts.app')
@section('title', isset($proposal) ? 'Change terms' : 'Submit a proposal')
@php
  // Also "Change terms" of a sent proposal ($proposal): then only the price, payment and timeline are on the page.
  $editing = isset($proposal);
  $hourly = $project->budget_type === 'hourly';
  $order = $project->isReserved(); // ordered from this freelancer's service
  $milestones = $editing ? ($proposal->milestones ?? []) : [];
  $page = [
      'hourly' => $hourly,
      'currency' => $project->currency,
      'pkr' => array_map(fn ($currency) => $currency['pkr'], config('marketplace.currencies')),
      'editing' => $editing,
      'milestones' => $milestones,
      'maxMilestones' => config('marketplace.limits.milestones'),
  ];
  $number = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
  $amount = $number($editing ? $proposal->amount : $project->budget_min);
  $start = $editing && $proposal->start_date->gt(today()) ? $proposal->start_date : today();
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container narrow">
    @if ($editing)
      <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('proposals') }}">Proposals</a><i class="bi bi-chevron-right"></i><a href="{{ route('proposals.show', $proposal->id) }}">Your proposal</a><i class="bi bi-chevron-right"></i><span aria-current="page">Change terms</span></nav>
      <div class="fl-page-head"><div><h1>Change terms</h1><p>Your new price and timeline go to {{ $project->client->display_name }}, who can accept them right away.</p></div></div>
    @else
      <nav class="breadcrumb fl-bc" aria-label="Breadcrumb">@if ($order)<a href="{{ route('proposals', ['tab' => 'invites']) }}">Proposals</a><i class="bi bi-chevron-right"></i><a href="{{ route('projects.show', $project) }}">Order</a>@else<a href="{{ route('home') }}">Freelancing</a><i class="bi bi-chevron-right"></i><a href="{{ route('find-work') }}">Find Work</a>@endif<i class="bi bi-chevron-right"></i><span aria-current="page">{{ $order ? 'Take the order' : 'Submit a proposal' }}</span></nav>
      @if ($invitation && ! $order)<x-note icon="bi-envelope-paper"><strong>{{ $project->client->display_name }} invited you to this project.</strong>@if ($invitation->message)<x-rich class="mt-2" :value="$invitation->message" />@endif</x-note>@endif
      <div class="fl-page-head"><div><h1>{{ $order ? 'Take the order' : 'Submit a proposal' }}</h1><p>{{ $order ? "Check the price and the date, then sign. The contract starts when {$project->client->display_name} accepts." : 'Tell the client why you’re the right person for this project.' }}</p></div></div>
    @endif
    <form id="proposalForm" action="{{ $editing ? route('proposals.update', $proposal->id) : route('proposals.store', $project) }}" data-method="{{ $editing ? 'PUT' : 'POST' }}" novalidate onsubmit="return false">
      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-briefcase"></i></span><div><h2 class="break-anywhere"><a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></h2><p>{{ $project->type_label }}: <b class="fl-amount">{{ $project->budget_label }}</b> · {{ $project->level_label }} · {{ $project->duration_label }}@if ($hourly) · {{ $project->commitment_label }}@endif</p></div></div>
        @unless ($editing)
          @if ($order)<x-rich :value="$project->description" data-more="420" /><div class="mt-6"><x-ordered-package :project="$project" /></div>
          @else<p class="text-muted mb-0">{{ \App\Support\RichText::excerpt($project->description, 400) }}</p>@endif
        @endunless
      </div>
      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box icon-box--green"><i class="bi bi-cash-stack"></i></span><div><h2>{{ $hourly ? 'Your hourly rate' : 'Your bid' }}</h2><p>{{ $hourly ? 'The rate you want for this project.' : 'A fixed price for the whole project.' }} If the client accepts it, the contract starts with these terms.</p></div></div>
        <div class="fl-bid">
          <div class="field"><label class="label" for="bid">{{ $hourly ? 'Hourly rate' : 'Bid amount' }} <span class="req">*</span></label>
            <div class="input-group"><select class="select" id="bidCur" name="currency" aria-label="Currency">@foreach (config('marketplace.currencies') as $code => $currency)<option value="{{ $code }}" @selected($code === ($editing ? $proposal->currency : $project->currency))>{{ $code }}</option>@endforeach</select><input class="input" id="bid" name="amount" type="number" min="1" step="any" inputmode="decimal" value="{{ $amount }}"></div>
            <span class="help">Propose in the client’s currency or your own.</span>
          </div>
          <div class="fl-bid__calc">
            <div class="row-between"><span>{{ $order ? 'Package price' : 'Client’s budget' }}</span><strong>{{ $project->budget_label }}</strong></div>
            <div class="row-between"><span>Your bid</span><strong id="cBid">—</strong></div>
            <div class="row-between"><span>{{ site('name') }} service fee</span><strong>Free</strong></div>
            <div class="row-between total"><span>Client will see</span><strong id="cSee">—</strong></div>
          </div>
        </div>
        @unless ($hourly)
          <fieldset class="field mt-6"><legend class="label">How do you want to be paid?</legend>
            <div class="fl-choice fl-choice--2">
              <label><input type="radio" name="payment" value="once" @checked(! $milestones)><span class="fl-choice__box"><i class="bi bi-flag"></i><strong>When the project is done</strong><span>One payment for the whole project.</span></span></label>
              <label><input type="radio" name="payment" value="milestones" @checked($milestones)><span class="fl-choice__box"><i class="bi bi-list-check"></i><strong>By milestone</strong><span>Split the work into steps. The client approves each one.</span></span></label>
            </div>
          </fieldset>
          <div class="mt-4" id="msBox" @unless ($milestones) hidden @endunless>
            <div class="form-stack" id="msList"></div>
            <div class="row-between mt-4" style="flex-wrap:wrap;gap:8px"><button class="btn btn-outline btn-sm" type="button" id="addMs"><i class="bi bi-plus-lg"></i>Add milestone</button><span class="help" id="msTotal" aria-live="polite"></span></div>
          </div>
        @endunless
      </div>
      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-calendar-check"></i></span><div><h2>Timeline</h2><p>How long will this take, and when can you start?</p></div></div>
        <div class="form-grid">
          <div class="field"><label class="label" for="dur">Estimated duration <span class="req">*</span></label><select class="select" id="dur" name="duration"><option value="">Select</option>@foreach (config('marketplace.proposal_durations') as $value => $label)<option value="{{ $value }}" @selected(($editing ? $proposal->duration : ($draft['duration'] ?? null)) === $value)>{{ $label }}</option>@endforeach</select></div>
          <div class="field"><label class="label" for="start">Can start on <span class="req">*</span></label><input class="input" id="start" name="start_date" type="date" min="{{ today()->toDateString() }}" max="{{ today()->addYear()->subDay()->toDateString() }}" value="{{ $start->toDateString() }}"></div>
        </div>
      </div>
      @unless ($editing)
        <div class="card form-section">
          <div class="form-section__head"><span class="icon-box"><i class="bi bi-pencil-square"></i></span><div><h2>{{ $order ? 'Your message' : 'Cover letter' }}</h2><p>{{ $order ? 'Add a question or a change if you need to.' : 'Introduce yourself and explain your approach.' }}</p></div></div>
          <textarea class="textarea" id="cover" name="cover_letter" rows="9" maxlength="5000" aria-label="Cover letter" placeholder="Hello! I have built 3 similar stores…" data-editor>{{ $draft['cover_letter'] ?? '' }}</textarea><span class="help">At least 50 characters.</span>
        </div>
        @if ($project->screening_question)
          <div class="card form-section">
            <div class="form-section__head"><span class="icon-box"><i class="bi bi-question-circle"></i></span><div><h2>Screening question</h2><p>The client asked you to answer this.</p></div></div>
            <div class="field"><label class="label break-anywhere" for="answer">{{ $project->screening_question }} <span class="req">*</span></label><textarea class="textarea" id="answer" name="screening_answer" rows="4" maxlength="2000" data-editor></textarea></div>
          </div>
        @endif
        <div class="card form-section">
          <div class="form-section__head"><span class="icon-box"><i class="bi bi-paperclip"></i></span><div><h2>Attachments</h2><p>Work samples or documents (optional).</p></div></div>
          <x-file-box id="prop" note="Only the client can download them." />
        </div>
      @endunless
      @if (! $editing || ! $proposal->undertaking)
        <div class="card form-section">
          <div class="form-section__head"><span class="icon-box icon-box--green"><i class="bi bi-pen"></i></span><div><h2>Undertaking</h2><p>Read it, tick the box and sign. The client signs the same undertaking when accepting your bid.</p></div></div>
          <x-undertaking />
        </div>
      @endif
      <p class="help text-danger mt-4" id="propError" role="alert"></p>
      <div class="form-actions"><a class="btn btn-ghost" href="{{ $editing ? route('proposals.show', $proposal->id) : route('projects.show', $project) }}">Cancel</a><button class="btn btn-primary btn-lg" type="submit" id="propSubmit"><i class="bi {{ $editing ? 'bi-check2' : 'bi-send' }}"></i>{{ $editing ? 'Save new terms' : ($order ? 'Send to the client' : 'Submit proposal') }}</button></div>
    </form>
  </div>
</section>
@endsection
@push('scripts')
<script nonce="{{ csp_nonce() }}">window.PROPOSAL = @json($page);</script>
<script src="{{ asset_v('js/proposal.js') }}"></script>
@endpush
