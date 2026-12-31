@extends('layouts.admin')
@section('title', 'Dashboard')
@section('subtitle', now()->format('l, j F Y'))
@use('App\Support\Money')
@php
  $periods = \App\Services\Admin\Overview::PERIODS;
  $period = $periods[$days];
  $rows = fn (string ...$keys) => array_map(fn ($label, $i) => ['label' => $label[0], 'short' => $label[1], 'values' => array_map(fn ($key) => $series[$key]['parts'][$i], $keys)], $labels, array_keys($labels));
  $rs = fn ($value) => Money::format(round($value), 'PKR');
  $first = ['7' => 'Day', '30' => 'Day', '84' => 'Week', '365' => 'Month'][$days];
  $kpi = fn (string $key) => ['now' => $series[$key]['total'], 'before' => $series[$key]['before'], 'parts' => $series[$key]['parts'], 'period' => $period];
@endphp
@section('actions')
  <nav class="seg" aria-label="Period">@foreach ($periods as $value => $label)<a href="{{ route('admin.dashboard', $value === 30 ? [] : ['days' => $value]) }}" @class(['is-active' => $value === $days]) @if ($value === $days) aria-current="true" @endif>{{ $label }}</a>@endforeach</nav>
@endsection
@section('content')
<section class="card adm-now" aria-label="Right now">
  @foreach ([
      ['bi-people', number_format($now['users']), 'Accounts', number_format($now['freelancers']).' freelancers · '.number_format($now['clients']).' clients', route('admin.freelancers')],
      ['bi-broadcast', number_format($now['online']), 'Online now', number_format($now['online_freelancers']).' freelancers · '.number_format($now['online'] - $now['online_freelancers']).' clients', route($now['online'] && ! $now['online_freelancers'] ? 'admin.clients' : 'admin.freelancers', ['status' => 'online'])],
      ['bi-megaphone', number_format($now['open_projects']), 'Open projects', number_format($now['waiting_bids']).' '.Str::plural('bid', $now['waiting_bids']).' waiting', route('admin.projects.index', ['status' => 'open'])],
      ['bi-kanban', number_format($now['active_contracts']), 'Contracts in progress', $rs($now['open_value']).' of work not finished', route('admin.contracts.index', ['status' => 'active'])],
      ['bi-hourglass-split', number_format($now['to_review']), 'Waiting for clients', 'to approve the work', route('admin.payments.index', ['status' => 'submitted'])],
      ['bi-cash-stack', $rs($now['paid_ever']), 'Earned so far', 'all projects together', route('admin.earnings')],
  ] as [$icon, $value, $label, $note, $url])
    <a href="{{ $url }}"><i class="bi {{ $icon }}"></i><div><span>{{ $label }}</span><strong>{{ $value }}</strong>@if ($note)<small>{{ $note }}</small>@endif</div></a>
  @endforeach
</section>

@if ($attention->isNotEmpty())
  <section class="adm-attention" aria-label="Needs attention">
    @foreach ($attention as [$label, $count, $icon, $url, $urgent])<a href="{{ $url }}" @class(['is-urgent' => $urgent])><i class="bi {{ $icon }}"></i><b>{{ number_format($count) }}</b>{{ $label }}</a>@endforeach
  </section>
@endif

<h2 class="adm-h2">Last {{ $period }}</h2>
<div class="nums">
  <x-admin.kpi label="Approved payments" icon="bi-cash-stack" :value="$rs($series['paid']['total'])" :now="$kpi('paid')['now']" :before="$kpi('paid')['before']" :parts="$kpi('paid')['parts']" :period="$period" :url="route('admin.payments.index', ['status' => 'approved'])" />
  @foreach ([
      ['approved', 'Milestones approved', 'bi-check2-circle', route('admin.payments.index', ['status' => 'approved'])],
      ['contracts', 'New contracts', 'bi-kanban', route('admin.contracts.index')],
      ['completed', 'Contracts completed', 'bi-flag', route('admin.contracts.index', ['status' => 'completed'])],
      ['projects', 'Projects posted', 'bi-megaphone', route('admin.projects.index')],
      ['bids', 'Bids sent', 'bi-send', route('admin.bids.index')],
      ['freelancers', 'New freelancers', 'bi-person-workspace', route('admin.freelancers')],
      ['clients', 'New clients', 'bi-building', route('admin.clients')],
  ] as [$key, $label, $icon, $url])
    <x-admin.kpi :label="$label" :icon="$icon" :value="number_format($series[$key]['total'])" :now="$series[$key]['total']" :before="$series[$key]['before']" :parts="$series[$key]['parts']" :period="$period" :url="$url" />
  @endforeach
</div>

<div class="adm-grid">
  <section class="card"><h2 class="card-title">Approved payments</h2><p class="adm-sub">Work that clients approved, in rupees. Clients pay freelancers directly.</p><x-admin.chart :rows="$rows('paid')" :series="[['Approved', 'one']]" money :first="$first" /></section>
  <section class="card"><h2 class="card-title">New accounts</h2><p class="adm-sub">People who signed up.</p><x-admin.chart :rows="$rows('freelancers', 'clients')" :series="[['Freelancers', 'freelancers'], ['Clients', 'clients']]" :first="$first" /></section>
  <section class="card"><h2 class="card-title">Projects posted</h2><p class="adm-sub">By clients.</p><x-admin.chart :rows="$rows('projects')" :series="[['Projects', 'one']]" :first="$first" /></section>
  <section class="card"><h2 class="card-title">Bids sent</h2><p class="adm-sub">By freelancers.</p><x-admin.chart :rows="$rows('bids')" :series="[['Bids', 'one']]" :first="$first" /></section>
</div>

<div class="adm-grid adm-grid--3">
  <section class="card"><h2 class="card-title">From project to finished work</h2><p class="adm-sub">Projects posted in the last {{ $period }}.</p>
    <ul class="hbars">@foreach ($funnel as [$label, $count])<li><span>{{ $label }}</span><b>{{ number_format($count) }}@if (! $loop->first && $funnel[0][1]) <em>{{ round(100 * $count / $funnel[0][1]) }}%</em>@endif</b><div>@if ($count)<i style="width:{{ 100 * $count / max(1, $funnel[0][1]) }}%"></i>@endif</div></li>@endforeach</ul>
  </section>
  <section class="card"><h2 class="card-title">Milestones of running contracts</h2><p class="adm-sub">Number and amount, about, in rupees.</p>
    <table class="adm-plain">@foreach ($milestones as $status => [$count, $value])<tr><td><span class="fl-status fl-status--{{ \App\Models\Milestone::STATUSES[$status][1] }}">{{ \App\Models\Milestone::STATUSES[$status][0] }}</span></td><td class="num"><b>{{ number_format($count) }}</b></td><td class="num">{{ $value ? $rs($value) : '—' }}</td></tr>@endforeach</table>
  </section>
  <section class="card"><h2 class="card-title">Categories</h2><p class="adm-sub">All projects, and freelancers in each.</p>
    @php $busiest = max(1, $categories->max('projects_count')); @endphp
    <ul class="hbars hbars--scroll">@foreach ($categories as $category)<li><span>{{ $category->name }}</span><b>{{ number_format($category->projects_count) }} <em>{{ number_format($category->freelancers_count) }} {{ Str::plural('freelancer', $category->freelancers_count) }}</em></b><div>@if ($category->projects_count)<i style="width:{{ 100 * $category->projects_count / $busiest }}%"></i>@endif</div></li>@endforeach</ul>
  </section>
</div>

<div class="adm-grid adm-grid--3">
  <section class="card card--flush"><div class="card__head"><h2>Projects that earned most</h2><a class="link-arrow" href="{{ route('admin.earnings') }}">All <i class="bi bi-arrow-right"></i></a></div>
    @forelse ($bestProjects as $contract)
      <a class="adm-mini" href="{{ route('admin.contracts.show', $contract) }}"><i class="bi bi-kanban"></i><div><strong>{{ $contract->title }}</strong><small>{{ $contract->freelancer->full_name }} for {{ $contract->client->display_name }}</small></div><b class="adm-mini__sum">{{ Money::format($contract->earned, $contract->currency) }}</b></a>
    @empty<x-empty icon="bi-cash-stack" title="Nothing approved in this period" />@endforelse
  </section>
  @foreach ([['Freelancers who earned most', $bestFreelancers, route('admin.earnings', ['by' => 'freelancer'])], ['Clients who paid most', $bestClients, route('admin.earnings', ['by' => 'client'])]] as [$heading, $people, $url])
    <section class="card card--flush"><div class="card__head"><h2>{{ $heading }}</h2><a class="link-arrow" href="{{ $url }}">All <i class="bi bi-arrow-right"></i></a></div>
      @forelse ($people as [$person, $count, $value])
        <a class="adm-mini" href="{{ route('admin.users.show', $person) }}"><x-avatar :user="$person" size="sm" /><div><strong>{{ $person->display_name }}</strong><small>{{ number_format($count) }} {{ Str::plural('milestone', $count) }} approved</small></div><b class="adm-mini__sum">{{ $rs($value) }}</b></a>
      @empty<x-empty icon="bi-cash-stack" title="Nothing approved in this period" />@endforelse
    </section>
  @endforeach
</div>

<div class="adm-grid">
  <section class="card card--flush"><div class="card__head"><h2>Latest activity</h2>@if (auth('admin')->user()->isSuper())<a class="link-arrow" href="{{ route('admin.activity') }}">All <i class="bi bi-arrow-right"></i></a>@endif</div>
    <div class="adm-feed">@forelse ($feed as $entry)
      <a class="adm-mini" href="{{ $entry->url ?? route('admin.users.show', $entry->user) }}"><i class="bi {{ $entry->icon }}"></i><div><strong>{{ $entry->user->display_name }}</strong><small title="{{ $entry->description }}">{{ $entry->description }}</small></div><time datetime="{{ $entry->created_at->toIso8601String() }}" title="{{ $entry->created_at->format('j M Y, g:i a') }}">{{ $entry->created_at->diffForHumans(short: true) }}</time></a>
    @empty<x-empty icon="bi-activity" title="Nothing yet" />@endforelse</div>
  </section>
  <section class="card card--flush"><div class="card__head"><h2>Milestones past their date</h2><a class="link-arrow" href="{{ route('admin.payments.index', ['status' => 'overdue']) }}">All <i class="bi bi-arrow-right"></i></a></div>
    @forelse ($overdue as $m)
      <a class="adm-mini" href="{{ route('admin.contracts.show', $m->contract) }}"><i class="bi bi-calendar-x"></i><div><strong>{{ $m->title }} · {{ $m->amount_label }}</strong><small>{{ $m->contract->freelancer->full_name }} for {{ $m->contract->client->display_name }} · {{ $m->status_label }}</small></div><time class="text-danger">{{ (int) $m->due_on->diffInDays(today()) }} {{ Str::plural('day', (int) $m->due_on->diffInDays(today())) }} late</time></a>
    @empty<x-empty icon="bi-calendar-check" title="Nothing is late" text="Milestones of running contracts whose date has passed appear here." />@endforelse
  </section>
</div>
@endsection
