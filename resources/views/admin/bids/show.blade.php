@extends('layouts.admin')
@section('title', 'Bid of '.$bid->freelancer->full_name)
@section('subtitle', 'Sent '.$bid->created_at->format('j M Y, g:i a').' for “'.$bid->project->title.'”')
@section('crumb', 'Bids')
@section('crumb-url', route('admin.bids.index'))
@use('App\Support\Money')
@section('actions')
  @if ($bid->project->contract && $bid->project->contract->freelancer_id === $bid->user_id)<a class="btn btn-primary btn-sm" href="{{ route('admin.contracts.show', $bid->project->contract) }}"><i class="bi bi-kanban"></i>Open the contract</a>@endif
@endsection
@section('content')
<div class="nums">
  <x-admin.kpi label="Bid" icon="bi-tag" :value="$bid->amount_label" :note="'Budget: '.$bid->project->budget_label" />
  <x-admin.kpi label="Time" icon="bi-clock" :value="$bid->duration_label" :note="'Can start '.$bid->start_date->format('j M Y')" />
  <x-admin.kpi label="Seen by the client" icon="bi-eye" :value="$bid->viewed_at?->format('j M Y') ?? 'Not yet'" :note="$bid->shortlisted_at ? 'Shortlisted '.$bid->shortlisted_at->format('j M') : ($bid->archived_at ? 'Archived '.$bid->archived_at->format('j M') : null)" />
  <x-admin.kpi label="Other bids" icon="bi-people" :value="number_format($others->count())" note="on this project" />
</div>
<div class="adm-cols">
  <div class="stack">
    <div class="card"><div class="row-between mb-6"><h2 class="card-title mb-0">Cover letter</h2><x-admin.bid-status :bid="$bid" /></div><x-rich :value="$bid->cover_letter" />
      @if ($bid->screening_answer)<h3 class="mt-6">{{ $bid->project->screening_question ?: 'Answer to the question' }}</h3><x-rich :value="$bid->screening_answer" />@endif
    </div>
    @if ($bid->milestones)
      <div class="card card--flush"><div class="card__head"><h2>Payment plan</h2></div><div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Milestone</th><th>Due</th><th class="num">Amount</th></tr></thead><tbody>
        @foreach ($bid->milestones as $m)<tr><td>{{ $loop->iteration }}</td><td>{{ $m['title'] }}</td><td class="nowrap">{{ ! empty($m['due_on']) ? \Illuminate\Support\Carbon::parse($m['due_on'])->format('j M Y') : '—' }}</td><td class="num nowrap">{{ Money::format($m['amount'], $bid->currency) }}</td></tr>@endforeach
      </tbody></table></div></div>
    @endif
    @if ($bid->attachments->isNotEmpty())<div class="card"><h2 class="card-title">Files</h2>@foreach ($bid->attachments as $file)<div class="adm-file"><i class="bi bi-paperclip"></i><div><a href="{{ $file->url }}">{{ $file->name }}</a><small>{{ $file->size_label }}</small></div></div>@endforeach</div>@endif
    @if ($others->isNotEmpty())<section class="card card--flush"><div class="card__head"><h2>Other bids on this project</h2></div><x-admin.bids :bids="$others->each->setRelation('project', $bid->project)" :project="false" /></section>@endif
  </div>
  <aside class="card"><h2 class="card-title">Details</h2>
    <dl class="adm-dl adm-dl--narrow">
      <dt>Freelancer</dt><dd><a href="{{ route('admin.users.show', $bid->freelancer) }}">{{ $bid->freelancer->full_name }}</a></dd>
      <dt>Client</dt><dd><a href="{{ route('admin.users.show', $bid->project->client) }}">{{ $bid->project->client->display_name }}</a></dd>
      <dt>Project</dt><dd><a href="{{ route('admin.projects.show', $bid->project) }}">{{ $bid->project->title }}</a></dd>
      <dt>Undertaking</dt><dd>{{ $bid->undertaking ? 'Signed by '.$bid->undertaking->name.' on '.$bid->undertaking->signed_at->format('j M Y') : 'Not signed' }}</dd>
      @if ($bid->withdrawn_at)<dt>Withdrawn</dt><dd>{{ $bid->withdrawn_at->format('j M Y, g:i a') }}{{ $bid->withdraw_reason ? ': '.$bid->withdraw_reason : '' }}</dd>@endif
      <dt>Last changed</dt><dd>{{ $bid->updated_at->format('j M Y, g:i a') }}</dd>
    </dl>
  </aside>
</div>
@endsection
