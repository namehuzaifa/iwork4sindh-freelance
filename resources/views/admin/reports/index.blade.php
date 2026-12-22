@extends('layouts.admin')
@section('title', 'Reports')
@section('subtitle', 'Problems clients and freelancers reported on their contracts, with proof.')
@section('content')
<div class="card card--flush">
  <nav class="adm-tabs" aria-label="Report status">
    <a href="{{ route('admin.reports.index', array_filter(['user' => request('user')])) }}" @class(['is-active' => ! $status])>All <b>{{ $counts->sum() }}</b></a>
    @foreach (\App\Models\ContractReport::STATUSES as $value => [$label])<a href="{{ route('admin.reports.index', array_filter(['status' => $value, 'user' => request('user')])) }}" @class(['is-active' => $status === $value])>{{ $label }} <b>{{ $counts[$value] ?? 0 }}</b></a>@endforeach
  </nav>
  <form class="adm-filters">
    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    @if (request('user'))<input type="hidden" name="user" value="{{ (int) request('user') }}">@endif
    <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search by contract, name or email" aria-label="Search reports"><button class="btn btn-primary btn-sm" type="submit">Search</button>
    @if (request('q') || request('user'))<a class="btn btn-ghost btn-sm" href="{{ route('admin.reports.index', array_filter(['status' => $status])) }}">Clear</a>@endif
  </form>
  @if ($reports->isEmpty())
    <x-empty icon="bi-shield-check" title="No reports here" text="When a client or a freelancer reports a problem on a contract, it appears here." />
  @else
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Reported by</th><th>Against</th><th>Problem</th><th>Contract</th><th>Status</th><th>Sent</th><th><span class="sr-only">Open</span></th></tr></thead>
      <tbody>
        @foreach ($reports as $report)
          <tr>
            <td><div class="t-title"><div><strong>{{ $report->reporter->display_name }}</strong><span>{{ ucfirst($report->reporter->role) }}</span></div></div></td>
            <td>{{ $report->reported->display_name }}</td>
            <td style="min-width:200px">@if ($report->status === 'new')<strong>{{ $report->reason_label }}</strong>@else{{ $report->reason_label }}@endif<div class="help">{{ $report->files_count }} {{ Str::plural('file', $report->files_count) }} of proof</div></td>
            <td style="min-width:180px"><a href="{{ route('admin.contracts.show', $report->contract) }}">{{ Str::limit($report->contract->title, 60) }}</a></td>
            <td class="nowrap"><span class="fl-status fl-status--{{ $report->status_class }}">{{ $report->status_label }}</span></td>
            <td class="nowrap">{{ $report->created_at->format('j M Y, g:i a') }}</td>
            <td><div class="adm-actions"><a class="btn btn-soft btn-sm" href="{{ route('admin.reports.show', $report) }}">Open</a></div></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $reports->links() }}
  @endif
</div>
@endsection
