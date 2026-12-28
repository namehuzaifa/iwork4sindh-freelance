@extends('layouts.admin')
@section('title', 'Activity log')
@section('subtitle', $by === 'admins' ? 'Every change made in the admin panel.' : 'What freelancers and clients do on the website. Chat messages are not listed here.')
@section('content')
<div class="card card--flush">
  <nav class="adm-tabs" aria-label="Activity of">
    <a href="{{ route('admin.activity') }}" @class(['is-active' => $by === 'users']) @if ($by === 'users') aria-current="page" @endif>Freelancers &amp; clients</a>
    <a href="{{ route('admin.activity', ['by' => 'admins']) }}" @class(['is-active' => $by === 'admins']) @if ($by === 'admins') aria-current="page" @endif>Admins</a>
  </nav>
  <form class="adm-filters" data-auto>
    @if ($by === 'admins')<input type="hidden" name="by" value="admins">@endif
    <x-admin.search :placeholder="$by === 'admins' ? 'What was changed' : 'Person or project'" :clear="route('admin.activity', $by === 'admins' ? ['by' => 'admins'] : [])" :keys="['q', 'admin', 'role', 'type', 'from', 'to']">
    @if ($by === 'admins')
      <select class="select" name="admin" aria-label="Admin"><option value="">All admins</option>@foreach ($admins as $id => $name)<option value="{{ $id }}" @selected((int) request('admin') === $id)>{{ $name }}</option>@endforeach</select>
    @else
      <select class="select" name="role" aria-label="Who"><option value="">Everyone</option><option value="freelancer" @selected(request('role') === 'freelancer')>Freelancers</option><option value="client" @selected(request('role') === 'client')>Clients</option></select>
      <select class="select" name="type" aria-label="What"><option value="">Everything</option>@foreach (\App\Models\UserActivity::GROUPS as $value => [$label])<option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>@endforeach</select>
    @endif
    <div class="adm-dates"><label class="adm-date">From<input class="input" type="date" name="from" value="{{ request('from') }}" max="{{ today()->toDateString() }}"></label>
    <label class="adm-date">to<input class="input" type="date" name="to" value="{{ request('to') }}" max="{{ today()->toDateString() }}"></label></div>
    </x-admin.search>
  </form>
  @if ($entries->isEmpty())
    <x-empty icon="bi-clock-history" title="Nothing found" text="Try another search or clear the filters." />
  @elseif ($by === 'users')
    <x-admin.activities :entries="$entries" person />
  @else
    <div class="table-wrap"><table class="table table--log">
      <thead><tr><th>When</th><th>Admin</th><th>What</th><th>IP address</th></tr></thead>
      <tbody>
        @foreach ($entries as $entry)
          <tr><td class="nowrap">{{ $entry->created_at->format('j M Y, g:i a') }}</td><td class="nowrap">{{ $entry->admin?->name ?? 'Deleted admin' }}</td>
            <td>@if ($entry->subject instanceof \App\Models\User)<a href="{{ route('admin.users.show', $entry->subject) }}">{{ $entry->description }}</a>@else{{ $entry->description }}@endif</td><td class="nowrap text-muted">{{ $entry->ip_address }}</td></tr>
        @endforeach
      </tbody>
    </table></div>
  @endif
  {{ $entries->links() }}
</div>
@endsection
