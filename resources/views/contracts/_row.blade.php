{{-- One contract in a list. Needs $contract with project, client, freelancer and milestones. --}}
@php
  $other = $contract->otherParty(auth()->user());
  $done = $contract->milestones->where('status', 'approved')->count();
  $total = $contract->milestones->count();
@endphp
<div class="fl-row">
  <div class="break-anywhere"><h3><a href="{{ route('contracts.show', $contract) }}">{{ $contract->title }}</a></h3>
    <div class="fl-row__meta"><span class="fl-status fl-status--{{ $contract->status_class }}">{{ $contract->status_label }}</span><span class="fl-mini"><x-avatar :user="$other" size="sm" />{{ $other->display_name }}</span><span class="fl-amount">{{ $contract->amount_label }}</span><span>{{ $contract->start_date->isFuture() ? 'Starts' : 'Started' }} {{ $contract->start_date->format('j M Y') }}</span>@if ($total)<span>{{ $done }} of {{ $total }} milestones approved</span>@endif</div>
    @if ($total)<div class="progress mt-4" style="max-width:320px"><span style="width:{{ $done / $total * 100 }}%"></span></div>@endif
  </div>
  <div class="fl-row__actions"><a class="btn btn-soft btn-sm" href="{{ route('contracts.show', $contract) }}"><i class="bi bi-kanban"></i>Open</a></div>
</div>
