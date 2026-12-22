@extends('layouts.app')
@section('title', 'Send an offer')
@php
  $f = $proposal->freelancer;
  // $from: an offer the freelancer declined (or the client withdrew), sent again with changes
  $type = $from?->budget_type ?? $project->budget_type;
  $hourly = $type === 'hourly';
  $amount = rtrim(rtrim(number_format($from?->amount ?? $proposal->amount, 2, '.', ''), '0'), '.');
  $start = max($from?->start_date ?? $proposal->start_date, today());
  $end = $from?->end_date && $from->end_date->gte($start) ? $from->end_date->toDateString() : '';
  $milestones = $from?->milestones
      ? array_map(fn ($m) => ['title' => $m['title'], 'amount' => (float) $m['amount'], 'due_on' => $m['due_on'] && $m['due_on'] >= $start->toDateString() ? $m['due_on'] : ''], $from->milestones)
      : [['title' => 'First delivery', 'amount' => 0, 'due_on' => ''], ['title' => 'Final delivery', 'amount' => 0, 'due_on' => '']];
  $page = [
      'amount' => (float) $amount,
      'maxMilestones' => config('marketplace.limits.milestones'),
      'milestones' => $milestones,
      'keepAmounts' => (bool) $from?->milestones,
  ];
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container narrow">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a><i class="bi bi-chevron-right"></i><a href="{{ route('projects.proposals', ['project' => $project, 'proposal' => $proposal->id]) }}">Proposals</a><i class="bi bi-chevron-right"></i><span aria-current="page">Send an offer</span></nav>
    <div class="fl-page-head"><div><h1>{{ $from ? 'Edit and send again' : 'Send an offer' }}</h1><p>When {{ $f->first_name }} accepts the offer, the contract starts and the project is marked as hired.</p></div></div>
    @if ($from)
      <x-callout :tone="$from->status === 'declined' ? 'bad' : 'info'" icon="bi-pencil-square" :title="$from->status === 'declined' ? $f->first_name.' declined your last offer. Change what is needed and send it again.' : 'Your withdrawn offer, ready to change and send again.'"
        :meta="'Last offer: '.$from->amount_label.' · sent '.$from->created_at->format('j M Y')">
        @if ($from->decline_reason)<div class="fl-callout__body"><strong>Reason:</strong> {{ $from->decline_reason }}</div>@endif
      </x-callout>
    @endif
    <form id="offerForm" action="{{ route('offers.store', $proposal->id) }}" novalidate>
      <div class="card form-section"><div class="fl-mini"><x-avatar :user="$f" size="lg" /><div><strong style="font-size:var(--fs-lg)">{{ $f->full_name }}</strong><small>{{ $f->freelancerProfile?->title }} · {{ $f->location }}</small><small>Proposed {{ $proposal->amount_label }} · {{ $proposal->duration_label }}</small></div></div></div>
      <div class="card form-section"><div class="form-section__head"><span class="icon-box"><i class="bi bi-briefcase"></i></span><div><h2>Terms</h2><p>What you are hiring for.</p></div></div>
        <div class="form-grid">
          <div class="field span-2"><label class="label" for="oTitle">Contract title <span class="req">*</span></label><input class="input" id="oTitle" name="title" maxlength="120" value="{{ $from?->title ?? $project->title }}"></div>
          <div class="field"><label class="label" for="oType">Contract type</label><select class="select" id="oType" name="budget_type">@foreach (config('marketplace.budget_types') as $value => $label)<option value="{{ $value }}" @selected($value === $type)>{{ $label }}</option>@endforeach</select></div>
          <div class="field"><label class="label" for="oAmt"><span data-amount-label>{{ $hourly ? 'Hourly rate' : 'Total amount' }}</span> <span class="req">*</span></label>
            <div class="input-group"><select class="select" id="oCur" name="currency" aria-label="Currency">@foreach (config('marketplace.currencies') as $code => $currency)<option value="{{ $code }}" @selected($code === ($from?->currency ?? $proposal->currency))>{{ $code }}</option>@endforeach</select><input class="input" id="oAmt" name="amount" type="number" min="1" step="any" inputmode="decimal" value="{{ $amount }}"></div></div>
          <div class="field" id="weeklyField" @unless ($hourly) hidden @endunless><label class="label" for="oWeek">Weekly limit (hours) <span class="req">*</span></label><input class="input" id="oWeek" name="weekly_limit" type="number" min="1" max="80" value="{{ $from?->weekly_limit ?? 20 }}"></div>
          <div class="field"><label class="label" for="oStart">Start date <span class="req">*</span></label><input class="input" id="oStart" name="start_date" type="date" min="{{ today()->toDateString() }}" value="{{ $start->toDateString() }}"></div>
          <div class="field"><label class="label" for="oEnd">Expected end date <span class="help">(optional)</span></label><input class="input" id="oEnd" name="end_date" type="date" min="{{ today()->toDateString() }}" value="{{ $end }}"></div>
          <div class="field span-2"><label class="label" for="oScope">Scope of work <span class="req">*</span></label><textarea class="textarea" id="oScope" name="scope" rows="5" maxlength="5000" data-editor>{{ $from?->scope ?? $project->description }}</textarea></div>
        </div>
      </div>
      <div class="card form-section" id="msCard" @if ($hourly) hidden @endif><div class="form-section__head"><span class="icon-box icon-box--green"><i class="bi bi-flag"></i></span><div><h2>Milestones</h2><p>Split the work into steps you can review. Their amounts add up to the total.</p></div></div>
        <div class="form-stack" id="msList"></div>
        <div class="row-between mt-4" style="flex-wrap:wrap;gap:8px"><button class="btn btn-outline btn-sm" type="button" id="addMs"><i class="bi bi-plus-lg"></i>Add milestone</button><span class="help" id="msTotal" aria-live="polite"></span></div>
      </div>
      <div class="card form-section"><div class="form-section__head"><span class="icon-box"><i class="bi bi-chat-left-text"></i></span><div><h2>Message</h2><p>Optional note with the offer.</p></div></div>
        <textarea class="textarea" id="oMessage" name="message" rows="3" maxlength="2000" aria-label="Message" data-editor>{{ $from ? "Hi {$f->first_name}! I have changed the offer. Please have a look at the new terms." : "Hi {$f->first_name}! We liked your proposal and would like to work with you. Please review the terms." }}</textarea>
        <label class="check mt-4"><input type="checkbox" id="agree" name="agree" value="1"> I agree to the iWork4Sindh <a href="{{ route('terms') }}" target="_blank">Terms</a></label>
        <div class="note mt-4"><i class="bi bi-info-circle"></i><div>iWork4Sindh does not process payments. The agreed amount is recorded on the contract for both sides.</div></div>
      </div>
      <p class="help text-danger mt-4" id="offerError" role="alert"></p>
      <div class="form-actions"><a class="btn btn-ghost" href="{{ route('projects.proposals', ['project' => $project, 'proposal' => $proposal->id]) }}">Cancel</a><button class="btn btn-primary btn-lg" type="submit" id="offerSubmit"><i class="bi bi-send"></i>{{ $from ? 'Send new offer' : 'Send offer' }}</button></div>
    </form>
  </div>
</section>
@endsection
@push('scripts')
<script>window.OFFER = @json($page);</script>
<script src="{{ asset_v('js/offer.js') }}"></script>
@endpush
