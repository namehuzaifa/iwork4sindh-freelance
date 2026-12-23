@extends('layouts.admin')
@section('title', 'Users')
@section('subtitle', 'Freelancers and clients who signed up on the website.')
@section('actions')
  @if (auth('admin')->user()->isSuper())<a class="btn btn-outline btn-sm" href="{{ route('admin.users.export', request()->only(['q', 'role', 'status', 'country'])) }}"><i class="bi bi-download"></i>Download CSV</a>@endif
@endsection
@section('content')
<div class="card card--flush">
  <form class="adm-filters" data-auto>
    <x-admin.search placeholder="Name, business, email or phone" :clear="route('admin.users.index')" :keys="['q', 'role', 'status', 'country']">
    <select class="select" name="role" aria-label="Account type"><option value="">All accounts</option><option value="freelancer" @selected(request('role') === 'freelancer')>Freelancers</option><option value="client" @selected(request('role') === 'client')>Clients</option></select>
    <select class="select" name="status" aria-label="Status"><option value="">Any status</option>@foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
    <x-country-filter :counts="$countries" :selected="(string) request('country')" any="All countries" found="Users from" />
    </x-admin.search>
  </form>
  @if ($users->isEmpty())
    <x-empty icon="bi-people" title="No users found" text="Try another search or clear the filters." />
  @else
    <p class="adm-count">{{ number_format($users->total()) }} {{ Str::plural('user', $users->total()) }}</p>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>User</th><th>Account</th><th>Location</th><th>Status</th><th>Joined</th><th>Last online</th><th><span class="sr-only">Open</span></th></tr></thead>
      <tbody>
        @foreach ($users as $user)
          <tr>
            <td><div class="t-title"><x-avatar :user="$user" /><div><strong><a href="{{ route('admin.users.show', $user) }}">{{ $user->display_name }}</a></strong><span>{{ $user->email }}</span></div></div></td>
            <td>{{ ucfirst($user->role) }}</td>
            <td>{{ $user->location ?: '—' }}</td>
            <td><x-admin.status :user="$user" /></td>
            <td class="nowrap">{{ $user->created_at->format('j M Y') }}</td>
            <td class="nowrap">{{ $user->last_seen_at?->diffForHumans() ?? 'Never' }}</td>
            <td><div class="adm-actions"><a class="btn btn-soft btn-sm" href="{{ route('admin.users.show', $user) }}">Open</a></div></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $users->links() }}
  @endif
</div>
@endsection
