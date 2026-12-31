@extends('layouts.admin')
@section('title', $user->full_name.': identity')
@section('subtitle', ucfirst($user->role).' · sent '.$check->created_at->format('j M Y, g:i a'))
@section('crumb', 'Identity checks')
@section('crumb-url', route('admin.identity.index'))
@use('App\Models\IdentityCheck')
@php
  $pictures = $check->pictures();
  $suspended = $same->first(fn ($other) => $other->user->isSuspended());
  $sameRole = $same->first(fn ($other) => $other->user->role === $user->role && ! $other->user->isSuspended());
  $canApprove = $check->isPending() && ! $suspended && ! $user->isSuspended();
@endphp
@section('actions')
  <a class="btn btn-outline btn-sm" href="{{ route('admin.users.show', $user) }}"><i class="bi bi-person"></i>Open account</a>
  @unless ($check->isRejected())<button class="btn btn-danger btn-sm" type="button" data-modal-open="reject"><i class="bi bi-x-circle"></i>{{ $check->isApproved() ? 'Take the badge back' : 'Reject' }}</button>@endunless
  @if ($canApprove)<form method="post" action="{{ route('admin.identity.approve', $check) }}" data-once data-confirm="Verify {{ $user->full_name }}? The badge appears on the profile right away.">@csrf<button class="btn btn-green btn-sm" type="submit"><i class="bi bi-patch-check"></i>Approve</button></form>@endif
@endsection
@section('content')
@if ($suspended)<div class="adm-alert adm-alert--bad"><i class="bi bi-slash-circle"></i><div>The same document belongs to the suspended account <a href="{{ route('admin.users.show', $suspended->user) }}">{{ $suspended->user->email }}</a>, so it cannot be approved.</div></div>@endif
@if ($sameRole)<div class="adm-alert adm-alert--bad"><i class="bi bi-people"></i><div>Another {{ $user->role }} account sent the same document: <a href="{{ route('admin.users.show', $sameRole->user) }}">{{ $sameRole->user->email }}</a>. One person needs only one {{ $user->role }} account.</div></div>@endif
@if ($check->nameDiffers())<div class="adm-alert adm-alert--bad"><i class="bi bi-exclamation-triangle"></i><div>The account says “{{ $user->full_name }}”, the person typed “{{ $check->full_name }}”.</div></div>@endif
@if ($check->isRejected())
  <div class="adm-alert adm-alert--bad"><i class="bi bi-x-circle"></i><div>Rejected by {{ $check->reviewer?->name ?? 'a deleted admin' }} on {{ $check->reviewed_at?->format('j M Y, g:i a') }}: {{ implode(', ', array_filter([...array_map(fn ($reason) => IdentityCheck::REASONS[$reason][0] ?? $reason, $check->reasons ?? []), $check->note])) }}</div></div>
@elseif ($check->isApproved())
  <div class="adm-alert adm-alert--ok"><i class="bi bi-patch-check-fill"></i><div>Verified by {{ $check->reviewer?->name ?? 'a deleted admin' }} on {{ $check->reviewed_at?->format('j M Y, g:i a') }}.</div></div>
@endif
<div class="adm-cols">
  <div class="stack">
    <div class="card"><h2 class="card-title">Pictures</h2>
      @if ($check->isPurged())
        <p class="text-muted mb-0">The pictures and details were deleted, {{ (int) config('marketplace.identity.keep_days') }} days after the decision.</p>
      @else
        <div class="adm-ids">
          @foreach ($pictures as $kind => $label)
            <figure @class(['is-wide' => $kind === 'selfie'])><a href="{{ route('admin.identity.picture', [$check, $kind]) }}" target="_blank" rel="noopener"><img src="{{ route('admin.identity.picture', [$check, $kind]) }}" alt="{{ $label }}"></a><figcaption>{{ $label }}</figcaption></figure>
          @endforeach
        </div>
        <p class="help mb-0 mt-4">Click a picture to see it large. Please do not save or share them. That you opened this page is in the activity log.</p>
      @endif
    </div>
  </div>
  <aside class="stack">
    <div class="card"><h2 class="card-title tag-title">What the person typed</h2>
      <dl class="adm-dl adm-dl--narrow">
        <dt>Document</dt><dd>{{ $check->document_label }}</dd>
        <dt>Number</dt><dd><strong>{{ $check->number_label }}</strong></dd>
        @unless ($check->isPurged())
          <dt>Full name</dt><dd>{{ $check->full_name }}</dd>
          <dt>Date of birth</dt><dd>{{ \Illuminate\Support\Carbon::parse($check->birth_date)->format('j M Y') }} <span class="text-muted">{{ $check->age }} years old</span>@if ($check->age < 18) <span class="badge badge-warning">Under 18</span>@endif</dd>
        @endunless
        <dt>Valid until</dt><dd>{{ $check->expires_on?->format('j M Y') ?? 'Lifetime' }}@if ($check->expires_on?->isPast() && ! $check->expires_on->isToday()) <span class="badge badge-danger">Expired</span>@endif</dd>
      </dl>
      <p class="help mb-0 mt-4">Agreed to: “{{ $check->consent }}”</p>
    </div>
    @if ($check->isPending())
      <div class="card"><h2 class="card-title tag-title">What to compare</h2>
        <ol class="adm-steps adm-steps--list">
          <li>The document is an original, complete and readable.</li>
          <li>Name, number and dates are the ones typed.</li>
          <li>The name is the one on the account: <strong>{{ $user->full_name }}</strong>.</li>
          <li>The face in the selfie is the face on the document.</li>
          <li>The document in the selfie is the same one.</li>
        </ol>
        <p class="help mb-0 mt-4">This check cannot tell whether NADRA really issued a card. If you doubt it, reject it and say why.</p>
      </div>
    @endif
    <div class="card"><h2 class="card-title tag-title">Account</h2>
      <div class="row"><x-avatar :user="$user" size="lg" /><div><strong>{{ $user->display_name }}</strong><div class="help">{{ $user->email }}</div></div></div>
      <dl class="adm-dl adm-dl--narrow mt-4">
        <dt>Status</dt><dd><x-admin.status :user="$user" /></dd>
        <dt>Location</dt><dd>{{ $user->location ?: '—' }}</dd>
        <dt>Phone</dt><dd>{{ $user->phone ?: '—' }}</dd>
        <dt>Joined</dt><dd>{{ $user->created_at->format('j M Y') }}</dd>
      </dl>
    </div>
    @if ($same->isNotEmpty())
      <div class="card"><h2 class="card-title tag-title">Same document</h2>
        <ul class="adm-log">@foreach ($same as $other)<li><a href="{{ route('admin.identity.show', $other) }}">{{ $other->user->display_name }}</a> ({{ $other->user->role }})<small>{{ $other->user->isSuspended() ? 'Suspended' : $other->status_label }} · {{ $other->created_at->format('j M Y') }}</small></li>@endforeach</ul>
        <p class="help mb-0">A freelancer and a client account for the same person is fine.</p>
      </div>
    @endif
    @if ($earlier->isNotEmpty())
      <div class="card"><h2 class="card-title tag-title">Other requests of this account</h2>
        <ul class="adm-log">@foreach ($earlier as $other)<li><a href="{{ route('admin.identity.show', $other) }}">{{ $other->document_label }} …{{ $other->number_end }}</a><small>{{ $other->status_label }} · {{ $other->created_at->format('j M Y') }}</small></li>@endforeach</ul>
      </div>
    @endif
    <div class="card"><h2 class="card-title tag-title">Admin history</h2><x-admin.history :entries="$history" none="No admin has opened it before." /></div>
  </aside>
</div>
@unless ($check->isRejected())
<x-admin.modal id="reject" :title="$check->isApproved() ? 'Take the badge back' : 'Reject this request'" :action="route('admin.identity.reject', $check)" :submit="$check->isApproved() ? 'Take back' : 'Reject & tell the person'" danger>
  <p class="text-muted mb-0">{{ $user->first_name }} gets the reasons on the site and by email, and can send the documents again.{{ $check->isApproved() ? ' Running contracts go on.' : '' }}</p>
  <fieldset class="field"><legend class="label">What is wrong?</legend>
    @foreach (IdentityCheck::REASONS as $reason => [$label])<label class="check"><input type="checkbox" name="reasons[]" value="{{ $reason }}" @checked(in_array($reason, (array) old('reasons', []), true))><span>{{ $label }}</span></label>@endforeach
  </fieldset>
  <div class="field"><label class="label" for="idNote">Message to {{ $user->first_name }}</label><textarea class="textarea" id="idNote" name="note" rows="3" maxlength="1000" placeholder="Optional. Do not write the document number here: it is sent by email.">{{ old('note') }}</textarea></div>
</x-admin.modal>
@endunless
@endsection
