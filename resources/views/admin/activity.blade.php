@extends('layouts.admin')
@section('title', 'Activity log')
@section('subtitle', 'Every change made in the admin panel.')
@section('content')
<div class="card card--flush">
  <form class="adm-filters" data-auto><select class="select" name="admin" aria-label="Admin"><option value="">All admins</option>@foreach ($admins as $id => $name)<option value="{{ $id }}" @selected((int) request('admin') === $id)>{{ $name }}</option>@endforeach</select></form>
  @if ($activities->isEmpty())
    <x-empty icon="bi-clock-history" title="Nothing yet" text="Admin actions will appear here." />
  @else
    <div class="table-wrap"><table class="table">
      <thead><tr><th>When</th><th>Admin</th><th>What</th><th>IP address</th></tr></thead>
      <tbody>
        @foreach ($activities as $entry)
          <tr><td class="nowrap">{{ $entry->created_at->format('j M Y, g:i a') }}</td><td class="nowrap">{{ $entry->admin?->name ?? 'Deleted admin' }}</td>
            <td>@if ($entry->subject instanceof \App\Models\User)<a href="{{ route('admin.users.show', $entry->subject) }}">{{ $entry->description }}</a>@else{{ $entry->description }}@endif</td><td class="nowrap">{{ $entry->ip_address }}</td></tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $activities->links() }}
  @endif
</div>
@endsection
