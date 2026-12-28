@extends('layouts.admin')
@section('title', $project->title)
@section('subtitle', 'Posted by '.$project->client->display_name.' · '.$project->created_at->format('j M Y, g:i a'))
@section('crumb', 'Projects')
@section('crumb-url', route('admin.projects.index'))
@section('actions')
  @if (! $project->isRemoved() && $project->isVisibleTo(null))<a class="btn btn-outline btn-sm" href="{{ route('projects.show', $project->slug) }}" target="_blank" rel="noopener"><i class="bi bi-eye"></i>View on website</a>@endif
  @if ($project->isOpen() || $project->is_featured)
    <form method="post" action="{{ route('admin.projects.feature', $project) }}">@csrf<input type="hidden" name="featured" value="{{ $project->is_featured ? 0 : 1 }}"><button class="btn btn-outline btn-sm" type="submit"><i class="bi bi-lightning-charge{{ $project->is_featured ? '-fill' : '' }}"></i>{{ $project->is_featured ? 'Stop featuring' : 'Feature' }}</button></form>
  @endif
  @if ($project->isRemoved())
    <form method="post" action="{{ route('admin.projects.restore', $project) }}" data-confirm="Put this project back on the website?">@csrf<button class="btn btn-green btn-sm" type="submit"><i class="bi bi-arrow-counterclockwise"></i>Restore</button></form>
  @else
    <button class="btn btn-danger btn-sm" type="button" data-modal-open="remove"><i class="bi bi-slash-circle"></i>Remove</button>
  @endif
@endsection
@section('content')
@if ($project->isRemoved())<div class="adm-alert adm-alert--bad"><i class="bi bi-slash-circle"></i><div>Removed on {{ $project->removed_at?->format('j M Y, g:i a') }}. Reason: {{ $project->removed_reason }}</div></div>@endif
@if ($project->client->isSuspended())<div class="adm-alert adm-alert--bad"><i class="bi bi-person-slash"></i><div>The client’s account is suspended, so this project is hidden from the website.</div></div>@endif
<div class="adm-cols">
  <div class="stack">
    <div class="card">
      <div class="row-between mb-6"><h2 class="card-title mb-0">Details</h2><div class="row"><x-admin.project-status :project="$project" /></div></div>
      <dl class="adm-dl">
        <dt>Client</dt><dd><a href="{{ route('admin.users.show', $project->client) }}">{{ $project->client->display_name }}</a> <span class="text-muted">{{ $project->client->email }}</span></dd>
        @if ($project->package)<dt>Ordered service</dt><dd>@if ($project->service_id)<a href="{{ route('admin.services.show', $project->service_id) }}">{{ $project->package['service'] }}</a>@else{{ $project->package['service'] }}@endif <span class="text-muted">{{ $project->package['name'] }} package{{ $project->forFreelancer ? ', from '.$project->forFreelancer->full_name : ', now open to all freelancers' }}</span></dd>@endif
        <dt>Category</dt><dd>{{ $project->category->name }}</dd>
        <dt>Budget</dt><dd>{{ $project->type_label }}: {{ $project->budget_label }}</dd>
        <dt>Scope</dt><dd>{{ implode(' · ', [$project->size_label, $project->duration_label, $project->commitment_label, $project->level_label]) }}</dd>
        <dt>Who can apply</dt><dd>{{ $project->talent_label }}</dd>
        <dt>Skills</dt><dd>@forelse ($project->skills as $skill)<span class="chip chip--sm">{{ $skill->name }}</span> @empty — @endforelse</dd>
        <dt>Screening question</dt><dd>{{ $project->screening_question ?: '—' }}</dd>
        <dt>Attachments</dt><dd>@forelse ($project->attachments as $file)<div><a href="{{ route('projects.file', $file) }}">{{ $file->name }}</a> <span class="text-muted">{{ $file->size_label }}</span></div>@empty — @endforelse</dd>
        <dt>Bids</dt><dd>{{ number_format($project->proposals_count) }} received · {{ number_format($project->invitations_count) }} {{ Str::plural('invitation', $project->invitations_count) }} sent</dd>
        @if ($project->contract)<dt>Hired</dt><dd><a href="{{ route('admin.users.show', $project->contract->freelancer) }}">{{ $project->contract->freelancer->full_name }}</a> · {{ $project->contract->amount_label }} · {{ $project->contract->status_label }}</dd>@endif
        <dt>Saved by</dt><dd>{{ number_format($project->saved_by_count) }} {{ Str::plural('freelancer', $project->saved_by_count) }}</dd>
        @if ($project->closed_at)<dt>Closed by client</dt><dd>{{ $project->closed_at->format('j M Y, g:i a') }}</dd>@endif
        <dt>Last changed</dt><dd>{{ $project->updated_at->format('j M Y, g:i a') }}</dd>
      </dl>
    </div>
    <section class="card card--flush"><div class="card__head"><h2>Bids ({{ $bids->count() }})</h2></div>
      @if ($bids->isEmpty())<x-empty icon="bi-send" title="No bids yet" />@else<x-admin.bids :bids="$bids->each->setRelation('project', $project)" :project="false" />@endif
    </section>
    <div class="card"><h2 class="card-title">Description</h2><x-rich :value="$project->description" /></div>
  </div>
  <aside class="stack">
    @if ($invitations->isNotEmpty())
      <div class="card"><h2 class="card-title tag-title">Invited freelancers ({{ $invitations->count() }})</h2>
        <ul class="adm-log">@foreach ($invitations as $invitation)<li><a href="{{ route('admin.users.show', $invitation->freelancer) }}">{{ $invitation->freelancer->full_name }}</a><small>{{ $bids->contains('user_id', $invitation->freelancer_id) ? 'Sent a bid' : ($invitation->isPending() ? 'No answer yet' : 'Said no') }} · {{ $invitation->created_at->format('j M Y') }}</small></li>@endforeach</ul>
      </div>
    @endif
    <div class="card"><h2 class="card-title tag-title">Admin history</h2><x-admin.history :entries="$history" none="No admin has changed this project." /></div>
  </aside>
</div>
<x-admin.modal id="remove" title="Remove this project" :action="route('admin.projects.remove', $project)" submit="Remove project" danger>
  <p class="text-muted mb-0">The project disappears from the website. You can restore it at any time.</p>
  <div class="field"><label class="label" for="reason">Reason (the client sees this) <span class="req">*</span></label><textarea class="textarea" id="reason" name="reason" rows="3" minlength="5" maxlength="500" required></textarea></div>
</x-admin.modal>
@endsection
