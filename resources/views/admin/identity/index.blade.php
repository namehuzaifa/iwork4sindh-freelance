@extends('layouts.admin')
@section('title', 'Identity checks')
@section('subtitle', 'CNICs and passports people sent to get the “Identity verified” badge.')
@use('App\Models\IdentityCheck')
@section('content')
<div class="card card--flush">
  <nav class="adm-tabs" aria-label="Status">
    @foreach (IdentityCheck::STATUSES as $value => [$label])<a href="{{ route('admin.identity.index', ['status' => $value]) }}" @class(['is-active' => $status === $value])>{{ $label }} <b>{{ $counts[$value] ?? 0 }}</b></a>@endforeach
    <a href="{{ route('admin.identity.index', ['status' => 'all']) }}" @class(['is-active' => ! $status])>All <b>{{ $counts->sum() }}</b></a>
  </nav>
  <form class="adm-filters">
    <input type="hidden" name="status" value="{{ $status ?? 'all' }}">
    <x-admin.search placeholder="Search by name or email" :clear="route('admin.identity.index', ['status' => $status ?? 'all'])" :keys="['q']"></x-admin.search>
  </form>
  @if ($checks->isEmpty())
    <x-empty icon="bi-person-vcard" :title="$status === 'pending' ? 'Nothing to check' : 'No requests here'" text="When someone sends a CNIC or passport, it appears here." />
  @else
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Person</th><th>Account</th><th>Document</th><th>Status</th><th>Sent</th><th><span class="sr-only">Open</span></th></tr></thead>
      <tbody>
        @foreach ($checks as $check)
          <tr>
            <td><div class="t-title"><x-avatar :user="$check->user" /><div><strong>{{ $check->user->full_name }}</strong><span>{{ $check->user->email }}</span></div></div></td>
            <td>{{ ucfirst($check->user->role) }}@if ($check->user->isSuspended()) <span class="fl-status fl-status--bad">Suspended</span>@endif</td>
            <td class="nowrap">{{ $check->document_label }} <span class="text-muted">…{{ $check->number_end }}</span></td>
            <td class="nowrap"><span class="fl-status fl-status--{{ $check->status_class }}">{{ $check->status_label }}</span>@if ($check->reviewed_at)<div class="help">{{ $check->reviewer?->name ?? 'A deleted admin' }}, {{ $check->reviewed_at->format('j M Y') }}</div>@endif</td>
            <td class="nowrap">{{ $check->created_at->format('j M Y, g:i a') }}@if ($check->isPending())<div class="help">{{ $check->created_at->diffForHumans() }}</div>@endif</td>
            <td><div class="adm-actions"><a class="btn btn-soft btn-sm" href="{{ route('admin.identity.show', $check) }}">{{ $check->isPending() ? 'Check' : 'Open' }}</a></div></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $checks->links() }}
  @endif
</div>
@endsection
