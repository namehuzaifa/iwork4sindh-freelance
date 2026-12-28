@extends('layouts.admin')
@section('title', 'Earnings')
@section('subtitle', 'What each project earned, and the total. Earned is what the client approved; the website moves no money.')
@use('App\Support\Money')
@php
  $views = \App\Http\Controllers\Admin\EarningController::VIEWS;
  $rs = fn ($value) => Money::format(round($value), 'PKR');
  $keep = request()->only(['q', 'status', 'currency', 'from', 'to']);
  $about = fn (string $key) => count($totals[$key]) > 1 ? 'about '.$rs($totals['rupees'][$key]).' together' : null;
  $average = $totals['paid_projects'] ? $totals['rupees']['earned'] / $totals['paid_projects'] : 0;
@endphp
@section('actions')
  @if (auth('admin')->user()->isSuper())<a class="btn btn-outline btn-sm" href="{{ route('admin.earnings.export', $keep + ['by' => $by]) }}"><i class="bi bi-download"></i>Download CSV</a>@endif
@endsection
@section('content')
<div class="nums">
  <x-admin.kpi label="Total earned" icon="bi-cash-stack" :value="Money::list($totals['earned'])" :note="implode(' · ', array_filter([$about('earned'), number_format($totals['steps']).' '.Str::plural('milestone', $totals['steps']).' approved']))" />
  <x-admin.kpi label="Waiting for clients" icon="bi-hourglass-split" :value="Money::list($totals['waiting'])" :note="$about('waiting') ?? 'sent, not approved yet'" :url="route('admin.payments.index', ['status' => 'submitted'])" />
  <x-admin.kpi label="Still to do" icon="bi-tools" :value="Money::list($totals['to_do'])" :note="$about('to_do') ?? 'in contracts that are running'" />
  <x-admin.kpi label="Average per project" icon="bi-calculator" :value="$rs($average)" :note="number_format($totals['paid_projects']).' of '.number_format($totals['projects']).' '.Str::plural('project', $totals['projects']).' earned something'" />
</div>

<section class="card"><h2 class="card-title">Earned per month</h2><p class="adm-sub">All projects of the last 12 months, about, in rupees.</p><x-admin.chart :rows="$months->all()" :series="[['Earned', 'one']]" money first="Month" /></section>

<div class="card card--flush">
  <nav class="adm-tabs" aria-label="Earnings">@foreach ($views as $key => [$label])<a href="{{ route('admin.earnings', $keep + ($key === 'project' ? [] : ['by' => $key])) }}" @class(['is-active' => $key === $by]) @if ($key === $by) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav>
  <form class="adm-filters" data-auto>
    @if ($by !== 'project')<input type="hidden" name="by" value="{{ $by }}">@endif
    <x-admin.search placeholder="Project or person" :clear="route('admin.earnings', $by === 'project' ? [] : ['by' => $by])" :keys="['q', 'status', 'currency', 'from', 'to']">
    <select class="select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (\App\Models\Contract::STATUSES as $value => [$label])<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach<option value="waiting" @selected(request('status') === 'waiting')>Waiting for the client</option></select>
    <select class="select" name="currency" aria-label="Currency"><option value="">All currencies</option>@foreach (config('marketplace.currencies') as $code => $info)<option value="{{ $code }}" @selected(request('currency') === $code)>{{ $code }}</option>@endforeach</select>
    @if ($by === 'project')<select class="select" name="sort" aria-label="Order">@foreach (\App\Services\Admin\Earnings::SORTS as $value => $label)<option value="{{ $value === 'earned' ? '' : $value }}" @selected(request('sort', 'earned') === $value)>{{ $label }}</option>@endforeach</select>@endif
    <div class="adm-dates"><label class="adm-date">Approved from<input class="input" type="date" name="from" value="{{ request('from') }}" max="{{ today()->toDateString() }}"></label>
    <label class="adm-date">to<input class="input" type="date" name="to" value="{{ request('to') }}" max="{{ today()->toDateString() }}"></label></div>
    </x-admin.search>
  </form>
  @if (! $totals['projects'])
    <x-empty icon="bi-cash-stack" title="No projects found" text="A project appears here when a client hires a freelancer. Try another search or clear the filters." />
  @elseif ($by === 'project')
    <x-admin.earnings :contracts="$contracts" :totals="$totals" />
    {{ $contracts->links() }}
  @else
    <div class="table-wrap"><table class="table table--money">
      <thead><tr><th>{{ $by === 'client' ? 'Client' : 'Freelancer' }}</th><th class="num">Projects</th><th class="num">Milestones approved</th><th class="num">{{ $by === 'client' ? 'Paid' : 'Earned' }}</th><th>Share of all</th><th class="num">Average per project</th><th class="num">Waiting</th><th class="num">To do</th><th>Last approved</th></tr></thead>
      <tbody>
        @foreach ($rows as $row)
          @php $person = $people[$row->person]; $share = $totals['rupees']['earned'] ? 100 * $row->earned / $totals['rupees']['earned'] : 0; @endphp
          <tr>
            <td><div class="t-title"><x-avatar :user="$person" size="sm" /><div><strong><a href="{{ route('admin.users.show', [$person, 'tab' => 'earnings']) }}">{{ $person->display_name }}</a></strong><span>{{ $person->isClient() ? $person->location : $person->freelancerProfile?->title }}</span></div></div></td>
            <td class="num">{{ number_format($row->projects) }}</td>
            <td class="num">{{ number_format($row->steps) }}</td>
            <td class="num nowrap"><b @class(['is-earned' => $row->earned > 0])>{{ $rs($row->earned) }}</b></td>
            <td><div class="adm-progress"><span>{{ round($share) }}%</span><i><b style="width:{{ round($share, 1) }}%"></b></i></div></td>
            <td class="num nowrap">{{ $row->paid_projects ? $rs($row->earned / $row->paid_projects) : '—' }}</td>
            <td class="num nowrap">{{ $row->waiting > 0 ? $rs($row->waiting) : '—' }}</td>
            <td class="num nowrap">{{ $row->to_do > 0 ? $rs($row->to_do) : '—' }}</td>
            <td class="nowrap">{{ $row->last_paid ? \Illuminate\Support\Carbon::parse($row->last_paid)->format('j M Y') : '—' }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot><tr><th scope="row">Total</th><td class="num">{{ number_format($totals['projects']) }}</td><td class="num">{{ number_format($totals['steps']) }}</td><td class="num">{{ $rs($totals['rupees']['earned']) }}</td><td></td><td class="num">{{ $rs($average) }}</td><td class="num">{{ $rs($totals['rupees']['waiting']) }}</td><td class="num">{{ $rs($totals['rupees']['to_do']) }}</td><td></td></tr></tfoot>
    </table></div>
    <p class="adm-count">Amounts are about, in rupees.</p>
    {{ $rows->links() }}
  @endif
</div>
@endsection
