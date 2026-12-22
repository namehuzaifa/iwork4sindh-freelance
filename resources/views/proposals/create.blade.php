@extends('layouts.app')
@section('title', 'Submit a proposal')
@php
  $hourly = $project->budget_type === 'hourly';
  $page = [
      'hourly' => $hourly,
      'currency' => $project->currency,
      'pkr' => array_map(fn ($currency) => $currency['pkr'], config('marketplace.currencies')),
  ];
  $suggested = rtrim(rtrim(number_format($project->budget_min, 2, '.', ''), '0'), '.');
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container narrow">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('home') }}">Freelancing</a><i class="bi bi-chevron-right"></i><a href="{{ route('find-work') }}">Find Work</a><i class="bi bi-chevron-right"></i><span aria-current="page">Submit a proposal</span></nav>
    @if ($invitation)<x-note icon="bi-envelope-paper"><strong>{{ $project->client->display_name }} invited you to this project.</strong>@if ($invitation->message)<x-rich class="mt-2" :value="$invitation->message" />@endif</x-note>@endif
    <div class="fl-page-head"><div><h1>Submit a proposal</h1><p>Tell the client why you’re the right person for this project.</p></div></div>
    <form id="proposalForm" action="{{ route('proposals.store', $project) }}" novalidate>
      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-briefcase"></i></span><div><h2 class="break-anywhere"><a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></h2><p>{{ $project->type_label }}: <b class="fl-amount">{{ $project->budget_label }}</b> · {{ $project->level_label }} · {{ $project->duration_label }}</p></div></div>
        <p class="text-muted mb-0">{{ \App\Support\RichText::excerpt($project->description, 400) }}</p>
      </div>
      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box icon-box--green"><i class="bi bi-cash-stack"></i></span><div><h2>{{ $hourly ? 'Your hourly rate' : 'Your bid' }}</h2><p>{{ $hourly ? 'The rate you want for this project.' : 'A fixed price for the whole project.' }}</p></div></div>
        <div class="fl-bid">
          <div class="field"><label class="label" for="bid">{{ $hourly ? 'Hourly rate' : 'Bid amount' }} <span class="req">*</span></label>
            <div class="input-group"><select class="select" id="bidCur" name="currency" aria-label="Currency">@foreach (config('marketplace.currencies') as $code => $currency)<option value="{{ $code }}" @selected($code === $project->currency)>{{ $code }}</option>@endforeach</select><input class="input" id="bid" name="amount" type="number" min="1" step="any" inputmode="decimal" value="{{ $suggested }}"></div>
            <span class="help">Propose in the client’s currency or your own.</span>
          </div>
          <div class="fl-bid__calc">
            <div class="row-between"><span>Client’s budget</span><strong>{{ $project->budget_label }}</strong></div>
            <div class="row-between"><span>Your bid</span><strong id="cBid">—</strong></div>
            <div class="row-between"><span>iWork4Sindh service fee</span><strong>Free</strong></div>
            <div class="row-between total"><span>Client will see</span><strong id="cSee">—</strong></div>
          </div>
        </div>
      </div>
      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-calendar-check"></i></span><div><h2>Timeline</h2><p>How long will this take, and when can you start?</p></div></div>
        <div class="form-grid">
          <div class="field"><label class="label" for="dur">Estimated duration <span class="req">*</span></label><select class="select" id="dur" name="duration"><option value="">Select</option>@foreach (config('marketplace.proposal_durations') as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
          <div class="field"><label class="label" for="start">Can start on <span class="req">*</span></label><input class="input" id="start" name="start_date" type="date" min="{{ today()->toDateString() }}" max="{{ today()->addYear()->subDay()->toDateString() }}" value="{{ today()->toDateString() }}"></div>
        </div>
      </div>
      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-pencil-square"></i></span><div><h2>Cover letter</h2><p>Introduce yourself and explain your approach.</p></div></div>
        <textarea class="textarea" id="cover" name="cover_letter" rows="9" maxlength="5000" aria-label="Cover letter" placeholder="Hello! I have built 3 similar stores…" data-editor></textarea><span class="help">At least 50 characters.</span>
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
      <p class="help text-danger mt-4" id="propError" role="alert"></p>
      <div class="form-actions"><a class="btn btn-ghost" href="{{ route('projects.show', $project) }}">Cancel</a><button class="btn btn-primary btn-lg" type="submit" id="propSubmit"><i class="bi bi-send"></i>Submit proposal</button></div>
    </form>
  </div>
</section>
@endsection
@push('scripts')
<script>window.PROPOSAL = @json($page);</script>
<script src="{{ asset_v('js/proposal.js') }}"></script>
@endpush
