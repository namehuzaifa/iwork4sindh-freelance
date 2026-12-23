@extends('layouts.admin')
@section('title', $contract->title)
@section('subtitle', 'Contract #'.$contract->id.' · started '.$contract->created_at->format('j M Y, g:i a'))
@section('crumb', 'Contracts')
@section('crumb-url', route('admin.contracts.index'))
@use('App\Support\Money')
@php
  [$done, $total, $approved] = $contract->progress();
  $isSuper = auth('admin')->user()->isSuper();
@endphp
@section('actions')
  @if ($contract->conversation && $isSuper)<a class="btn btn-outline btn-sm" href="{{ route('admin.contracts.messages', $contract) }}"><i class="bi bi-chat-dots"></i>Read messages ({{ $messageCount }})</a>@endif
  @if ($contract->isActive())<button class="btn btn-danger btn-sm" type="button" data-modal-open="cancel"><i class="bi bi-x-octagon"></i>Cancel contract</button>@endif
@endsection
@section('content')
@if ($contract->cancel_reason)<div class="adm-alert adm-alert--bad"><i class="bi bi-x-octagon"></i><div>Cancelled by the iWork4Sindh team on {{ $contract->ended_at?->format('j M Y, g:i a') }}. Reason: {{ $contract->cancel_reason }}</div></div>@endif
@foreach ([$contract->client, $contract->freelancer] as $party)
  @if ($party->isSuspended())<div class="adm-alert adm-alert--bad"><i class="bi bi-person-slash"></i><div>{{ $party->display_name }}’s account is suspended.</div></div>@endif
@endforeach
<div class="adm-cols">
  <div class="stack">
    <div class="card">
      <div class="row-between mb-6"><h2 class="card-title mb-0">Terms</h2><span class="fl-status fl-status--{{ $contract->status === 'cancelled' ? 'bad' : $contract->status_class }}">{{ $contract->status_label }}</span></div>
      <dl class="adm-dl">
        <dt>Client</dt><dd><a href="{{ route('admin.users.show', $contract->client) }}">{{ $contract->client->display_name }}</a> <span class="text-muted">{{ $contract->client->email }}</span></dd>
        <dt>Freelancer</dt><dd><a href="{{ route('admin.users.show', $contract->freelancer) }}">{{ $contract->freelancer->full_name }}</a> <span class="text-muted">{{ $contract->freelancer->email }}</span></dd>
        <dt>Project</dt><dd><a href="{{ route('admin.projects.show', $contract->project) }}">{{ $contract->project->title }}</a></dd>
        <dt>{{ $contract->isFixed() ? 'Fixed price' : 'Hourly rate' }}</dt><dd>{{ $contract->amount_label }}@if ($contract->weekly_limit) · up to {{ $contract->weekly_limit }} hrs/week @endif</dd>
        <dt>Dates</dt><dd>{{ $contract->start_date->format('j M Y') }} to {{ $contract->end_date?->format('j M Y') ?? 'open' }}</dd>
        @if ($contract->ended_at)<dt>Ended</dt><dd>{{ $contract->ended_at->format('j M Y, g:i a') }}{{ $contract->endedBy ? ' by '.$contract->endedBy->display_name : '' }}</dd>@endif
        @if ($total)<dt>Progress</dt><dd>{{ $done }} of {{ $total }} milestones approved · {{ Money::format($approved, $contract->currency) }} of {{ $contract->amount_label }}</dd>@endif
        <dt>Scope</dt><dd><x-rich :value="$contract->scope" /></dd>
      </dl>
    </div>

    <div class="card">
      <div class="row-between mb-6"><h2 class="card-title mb-0">Undertaking</h2><a class="btn btn-outline btn-sm" href="{{ route('admin.contracts.undertaking', $contract) }}"><i class="bi bi-printer"></i>Open &amp; print</a></div>
      @include('undertakings._signed', ['details' => true])
    </div>

    @if ($contract->milestones->isNotEmpty())
      <div class="card card--flush"><div class="card__head"><h2>Milestones</h2></div>
        <div class="table-wrap"><table class="table">
          <thead><tr><th>#</th><th>Milestone</th><th>Amount</th><th>Due</th><th>Status</th></tr></thead>
          <tbody>
            @foreach ($contract->milestones as $m)
              <tr>
                <td>{{ $m->position }}</td>
                <td style="min-width:220px"><strong>{{ $m->title }}</strong>
                  @if ($m->submission_note)<div class="help">Submitted: {{ \App\Support\RichText::excerpt($m->submission_note, 300) }}</div>@endif
                  @if ($m->change_note)<div class="help">Changes asked: {{ \App\Support\RichText::excerpt($m->change_note, 300) }}</div>@endif</td>
                <td class="nowrap">{{ Money::format($m->amount, $contract->currency) }}</td>
                <td class="nowrap">{{ $m->due_on?->format('j M Y') ?? '—' }}</td>
                <td class="nowrap"><span class="fl-status fl-status--{{ $m->status_class }}">{{ $m->status_label }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table></div>
      </div>
    @endif

    <div class="card"><h2 class="card-title">Files ({{ $contract->files->count() }})</h2>
      @forelse ($contract->files as $file)
        <div class="adm-file"><i class="bi {{ $file->icon }}"></i><div><a href="{{ $file->url }}">{{ $file->name }}</a><small>{{ $file->size_label }} · {{ $file->uploader?->display_name ?? 'Deleted user' }} · {{ $file->created_at->format('j M Y') }}{{ $file->milestone ? ' · with “'.$file->milestone->title.'”' : '' }}</small></div></div>
      @empty
        <p class="text-muted mb-0">No files shared.</p>
      @endforelse
    </div>

    <div class="card"><h2 class="card-title">Feedback</h2>
      @forelse ($contract->reviews as $review)
        <div class="adm-review">
          <div class="row-between"><div><x-stars :rating="$review->rating" /> <b>{{ $review->rating }}.0</b> <span class="text-muted">by {{ $review->reviewer->display_name }} · {{ $review->created_at->format('j M Y') }}</span></div>
            @include('admin.reviews._actions')</div>
          @if ($review->comment)<p class="pre-line mb-0">“{{ $review->comment }}”</p>@endif
          @if ($review->isHidden())<p class="help mb-0"><i class="bi bi-eye-slash"></i> Hidden from profiles {{ $review->hidden_at->format('j M Y') }}. Reason: {{ $review->hidden_reason }}</p>@endif
        </div>
      @empty
        <p class="text-muted mb-0">{{ $contract->isActive() ? 'Feedback is left when the contract ends.' : 'No feedback yet.' }}</p>
      @endforelse
    </div>
  </div>

  <aside class="stack">
    <div class="card"><h2 class="card-title tag-title">Reports ({{ $contract->reports->count() }})</h2>
      @if ($contract->reports->isEmpty())<p class="text-muted mb-0">Nobody has reported a problem on this contract.</p>@else
        <ul class="adm-log">@foreach ($contract->reports as $report)<li><a href="{{ route('admin.reports.show', $report) }}">#{{ $report->id }} {{ $report->reason_label }}</a> by {{ $report->reporter->display_name }}<small>{{ $report->status_label }} · {{ $report->created_at->format('j M Y') }}</small></li>@endforeach</ul>
      @endif
    </div>
    <div class="card"><h2 class="card-title tag-title">Activity</h2>
      <ul class="adm-log">@foreach ($contract->events as $event)<li>{{ $event->text }}<small>{{ $event->created_at->format('j M Y, g:i a') }}</small></li>@endforeach</ul>
    </div>
    <div class="card"><h2 class="card-title tag-title">Admin history</h2>
      @if ($history->isEmpty())<p class="text-muted mb-0">No admin has acted on this contract.</p>@else
        <ul class="adm-log">@foreach ($history as $entry)<li>{{ $entry->description }}<small>{{ $entry->admin?->name ?? 'Deleted admin' }} · {{ $entry->created_at->format('j M Y, g:i a') }}</small></li>@endforeach</ul>
      @endif
    </div>
  </aside>
</div>
<x-admin.modal id="cancel" title="Cancel this contract" :action="route('admin.contracts.cancel', $contract)" submit="Cancel contract" danger>
  <p class="text-muted mb-0">Work can no longer be submitted or approved. The client and the freelancer are told the reason and can still leave feedback.</p>
  <div class="field"><label class="label" for="cancelReason">Reason (both sides see this) <span class="req">*</span></label><textarea class="textarea" id="cancelReason" name="reason" rows="3" minlength="5" maxlength="500" required></textarea></div>
</x-admin.modal>
@include('admin.reviews._modal')
@endsection
