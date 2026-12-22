@extends('layouts.admin')
@section('title', 'Report #'.$report->id.': '.$report->reason_label)
@section('subtitle', 'Sent '.$report->created_at->format('j M Y, g:i a').' · on “'.$report->contract->title.'”')
@section('crumb', 'Reports')
@section('crumb-url', route('admin.reports.index'))
@php
  $contract = $report->contract;
  $isSuper = auth('admin')->user()->isSuper();
@endphp
@section('actions')
  <a class="btn btn-outline btn-sm" href="{{ route('admin.contracts.show', $contract) }}"><i class="bi bi-kanban"></i>Open contract</a>
  @if ($contract->conversation && $isSuper)<a class="btn btn-outline btn-sm" href="{{ route('admin.contracts.messages', $contract) }}"><i class="bi bi-chat-dots"></i>Read messages</a>@endif
  @if ($report->status === 'new')
    <form method="post" action="{{ route('admin.reports.update', $report) }}">@csrf @method('PUT')<input type="hidden" name="status" value="reviewing"><button class="btn btn-soft btn-sm" type="submit"><i class="bi bi-hourglass-split"></i>Mark under review</button></form>
  @endif
  <button class="btn btn-green btn-sm" type="button" data-modal-open="resolve"><i class="bi bi-check2-circle"></i>{{ $report->isOpen() ? 'Resolve & answer' : 'Change the answer' }}</button>
@endsection
@section('content')
@if (! $report->isOpen())
  <div class="adm-alert adm-alert--ok"><i class="bi bi-check-circle-fill"></i><div>Resolved by {{ $report->handler?->name ?? 'a deleted admin' }} on {{ $report->handled_at?->format('j M Y, g:i a') }}. The answer sent to {{ $report->reporter->display_name }}:<p class="pre-line mb-0 mt-2">{{ $report->admin_note }}</p></div></div>
@endif
<div class="adm-cols">
  <div class="stack">
    <div class="card">
      <div class="row-between mb-6"><h2 class="card-title mb-0">What happened</h2><span class="fl-status fl-status--{{ $report->status_class }}">{{ $report->status_label }}</span></div>
      <dl class="adm-dl">
        <dt>Problem</dt><dd><strong>{{ $report->reason_label }}</strong></dd>
        <dt>Reported by</dt><dd><a href="{{ route('admin.users.show', $report->reporter) }}">{{ $report->reporter->display_name }}</a> <span class="text-muted">{{ ucfirst($report->reporter->role) }} · {{ $report->reporter->email }}</span></dd>
        <dt>Against</dt><dd><a href="{{ route('admin.users.show', $report->reported) }}">{{ $report->reported->display_name }}</a> <span class="text-muted">{{ ucfirst($report->reported->role) }} · {{ $report->reported->email }}</span>@if ($report->reported->isSuspended()) <span class="fl-status fl-status--bad">Suspended</span>@endif</dd>
        <dt>Contract</dt><dd><a href="{{ route('admin.contracts.show', $contract) }}">{{ $contract->title }}</a> <span class="fl-status fl-status--{{ $contract->status === 'cancelled' ? 'bad' : $contract->status_class }}">{{ $contract->status_label }}</span> <span class="text-muted">{{ $contract->amount_label }}</span></dd>
        <dt>Details</dt><dd><x-rich :value="$report->details" /></dd>
      </dl>
    </div>
    <div class="card"><h2 class="card-title">Proof ({{ $report->files->count() }})</h2>
      @foreach ($report->files as $file)
        <div class="adm-file"><i class="bi {{ $file->icon }}"></i><div><a href="{{ $file->url }}">{{ $file->name }}</a><small>{{ $file->size_label }}</small></div></div>
      @endforeach
      <p class="help mb-0 mt-2">Files are downloaded, never opened in the browser. Only admins and the person who reported can download them.</p>
    </div>
    <div class="card"><h2 class="card-title">What you can do</h2>
      <ul class="adm-steps">
        <li>Read the contract, its files and its activity. Super admins can also read the chat.</li>
        <li>Contact both sides by email if you need more information. {{ $report->reported->display_name }} has not been told about this report.</li>
        <li>Cancel the contract from its page, or suspend an account from the user’s page, when it is needed.</li>
        <li>Then resolve the report with an answer. {{ $report->reporter->display_name }} sees it in the workspace and gets it by email.</li>
      </ul>
    </div>
  </div>
  <aside class="stack">
    <div class="card"><h2 class="card-title tag-title">Other reports</h2>
      @if ($otherReports->isEmpty())<p class="text-muted mb-0">No other reports on this contract or against {{ $report->reported->display_name }}.</p>@else
        <ul class="adm-log">@foreach ($otherReports as $other)<li><a href="{{ route('admin.reports.show', $other) }}">#{{ $other->id }} {{ $other->reason_label }}</a> by {{ $other->reporter->display_name }}<small>{{ $other->status_label }} · {{ $other->created_at->format('j M Y') }}{{ $other->contract_id === $contract->id ? ' · this contract' : '' }}</small></li>@endforeach</ul>
      @endif
    </div>
    <div class="card"><h2 class="card-title tag-title">Admin history</h2>
      @if ($history->isEmpty())<p class="text-muted mb-0">No admin has acted on this report.</p>@else
        <ul class="adm-log">@foreach ($history as $entry)<li>{{ $entry->description }}<small>{{ $entry->admin?->name ?? 'Deleted admin' }} · {{ $entry->created_at->format('j M Y, g:i a') }}</small></li>@endforeach</ul>
      @endif
    </div>
  </aside>
</div>
<x-admin.modal id="resolve" title="Resolve this report" :action="route('admin.reports.update', $report)" method="PUT" submit="Send answer & resolve">
  <input type="hidden" name="status" value="resolved">
  <p class="text-muted mb-0">{{ $report->reporter->display_name }} will see this answer in the workspace and get it by email.</p>
  <div class="field"><label class="label" for="adminNote">Your answer <span class="req">*</span></label><textarea class="textarea" id="adminNote" name="admin_note" rows="5" minlength="10" maxlength="2000" required placeholder="What you found and what was done, e.g. we spoke to the client and the payment was made.">{{ old('admin_note', $report->admin_note) }}</textarea></div>
</x-admin.modal>
@endsection
