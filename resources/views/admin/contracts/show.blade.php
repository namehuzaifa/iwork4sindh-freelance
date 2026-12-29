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
@if ($contract->cancel_reason)<div class="adm-alert adm-alert--bad"><i class="bi bi-x-octagon"></i><div>Cancelled by the {{ site('name') }} team on {{ $contract->ended_at?->format('j M Y, g:i a') }}. Reason: {{ $contract->cancel_reason }}</div></div>@endif
@foreach ([$contract->client, $contract->freelancer] as $party)
  @if ($party->isSuspended())<div class="adm-alert adm-alert--bad"><i class="bi bi-person-slash"></i><div>{{ $party->display_name }}’s account is suspended.</div></div>@endif
@endforeach
@php $waiting = $contract->milestones->where('status', \App\Models\Milestone::SUBMITTED)->count(); $next = $contract->isActive() ? $contract->milestones->where('status', '!=', \App\Models\Milestone::APPROVED)->whereNotNull('due_on')->sortBy('due_on')->first() : null; @endphp
<div class="nums">
  <x-admin.kpi :label="$contract->isFixed() ? 'Fixed price' : 'Hourly rate'" icon="bi-tag" :value="$contract->amount_label" :note="$contract->weekly_limit ? 'up to '.$contract->weekly_limit.' hours a week' : $contract->status_label" />
  <x-admin.kpi label="Approved" icon="bi-cash-stack" :value="$total ? Money::format($approved, $contract->currency) : '—'" :note="$total ? round(100 * $approved / max(1, $contract->milestones->sum('amount'))).'% of the price' : 'Hourly contracts have no milestones'" />
  <x-admin.kpi label="Milestones approved" icon="bi-check2-circle" :value="$total ? $done.' of '.$total : '—'" :note="$waiting && $contract->isActive() ? $waiting.' waiting for the client' : null" />
  <x-admin.kpi :label="$contract->isActive() ? 'Next date' : 'Ended'" icon="bi-calendar3" :value="$contract->isActive() ? ($next?->due_on->format('j M Y') ?? '—') : ($contract->ended_at?->format('j M Y') ?? '—')" :note="$next ? $next->title : null" :tone="$next && $next->due_on->lt(today()) ? 'bad' : null" />
</div>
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
        @if ($contract->ended_at)<dt>Ended</dt><dd>{{ $contract->ended_at->format('j M Y, g:i a') }}{{ $contract->endedBy ? ' by '.$contract->endedBy->display_name : ($contract->endedByItself() ? ' by itself: all the work was approved' : '') }}</dd>@endif
        @if ($endsOn = $contract->endsItselfOn())<dt>Ends by itself</dt><dd>{{ $contract->reports->contains(fn ($report) => $report->isOpen()) ? 'After the open report is resolved' : $endsOn->format('j M Y') }}</dd>@endif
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
          <thead><tr><th>Milestone</th><th class="num">Amount</th><th>Due</th><th>Status</th></tr></thead>
          <tbody>
            @foreach ($contract->milestones as $m)
              <tr>
                <td style="min-width:220px"><strong>{{ $m->position }}. {{ $m->title }}</strong>
                  @if ($m->submission_note)<div class="help">Submitted: {{ \App\Support\RichText::excerpt($m->submission_note, 300) }}</div>@endif
                  @if ($m->change_note)<div class="help">Changes asked: {{ \App\Support\RichText::excerpt($m->change_note, 300) }}</div>@endif</td>
                <td class="num nowrap"><b>{{ Money::format($m->amount, $contract->currency) }}</b></td>
                <td class="nowrap">{{ $m->due_on?->format('j M Y') ?? '—' }}</td>
                <td class="nowrap"><span class="fl-status fl-status--{{ $m->status_class }}">{{ $m->status_label }}</span>
                  @if ($m->submitted_at)<div class="help">Sent {{ $m->submitted_at->format('j M Y') }}</div>@endif
                  @if ($m->approved_at)<div class="help">Approved {{ $m->approved_at->format('j M Y') }}</div>@endif</td>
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
      <x-admin.history :entries="$history" none="No admin has acted on this contract." />
    </div>
  </aside>
</div>
<x-admin.modal id="cancel" title="Cancel this contract" :action="route('admin.contracts.cancel', $contract)" submit="Cancel contract" danger>
  <p class="text-muted mb-0">Work can no longer be submitted or approved. The client and the freelancer are told the reason and can still leave feedback.</p>
  <div class="field"><label class="label" for="cancelReason">Reason (both sides see this) <span class="req">*</span></label><textarea class="textarea" id="cancelReason" name="reason" rows="3" minlength="5" maxlength="500" required></textarea></div>
</x-admin.modal>
@include('admin.reviews._modal')
@endsection
