@extends('layouts.admin')
@section('title', 'Contracts')
@section('subtitle', 'Work agreed between clients and freelancers. Open one to help when something goes wrong.')
@section('content')
<div class="card card--flush">
  <form class="adm-filters" data-auto>
    @if (request('user'))<input type="hidden" name="user" value="{{ (int) request('user') }}">@endif
    <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Title, client or freelancer" aria-label="Search">
    <select class="select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (\App\Models\Contract::STATUSES as $value => [$label])<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
    <button class="btn btn-primary btn-sm" type="submit">Search</button>
    @if (request()->hasAny(['q', 'status', 'user']))<a class="btn btn-ghost btn-sm" href="{{ route('admin.contracts.index') }}">Clear</a>@endif
  </form>
  @if ($contracts->isEmpty())
    <x-empty icon="bi-kanban" title="No contracts found" text="A contract starts when a freelancer accepts an offer." />
  @else
    <p class="adm-count">{{ number_format($contracts->total()) }} {{ Str::plural('contract', $contracts->total()) }}</p>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Contract</th><th>Freelancer</th><th>Amount</th><th>Milestones</th><th>Status</th><th>Started</th><th><span class="sr-only">Open</span></th></tr></thead>
      <tbody>
        @foreach ($contracts as $contract)
          @php [$done, $total] = $contract->progress(); @endphp
          <tr>
            <td style="min-width:240px"><div class="t-title"><div><strong><a href="{{ route('admin.contracts.show', $contract) }}">{{ $contract->title }}</a></strong><span>{{ $contract->client->display_name }}</span></div></div></td>
            <td>{{ $contract->freelancer->full_name }}</td>
            <td class="nowrap">{{ $contract->amount_label }}</td>
            <td class="nowrap">{{ $total ? "{$done} of {$total} approved" : '—' }}</td>
            <td class="nowrap"><span class="fl-status fl-status--{{ $contract->status === 'cancelled' ? 'bad' : $contract->status_class }}">{{ $contract->status_label }}</span></td>
            <td class="nowrap">{{ $contract->start_date->format('j M Y') }}</td>
            <td><div class="adm-actions"><a class="btn btn-soft btn-sm" href="{{ route('admin.contracts.show', $contract) }}">Open</a></div></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $contracts->links() }}
  @endif
</div>
@endsection
