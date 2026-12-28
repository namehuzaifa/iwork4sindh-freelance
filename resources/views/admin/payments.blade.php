@extends('layouts.admin')
@section('title', 'Milestones & payments')
@section('subtitle', 'What clients approved and what is still open. The website moves no money: clients pay freelancers themselves.')
@use('App\Support\Money')
@section('actions')
  @if (auth('admin')->user()->isSuper())<a class="btn btn-outline btn-sm" href="{{ route('admin.payments.export', request()->only(['q', 'status', 'currency', 'user', 'from', 'to'])) }}"><i class="bi bi-download"></i>Download CSV</a>@endif
@endsection
@section('content')
<div class="nums">
  @foreach (['Approved' => ['approved', 'bi-cash-stack'], 'Waiting for review' => ['submitted', 'bi-hourglass-split'], 'In progress' => ['working', 'bi-tools'], 'Not started' => ['pending', 'bi-pause-circle']] as $label => [$status, $icon])
    @php $sum = $sums[$label]; @endphp
    <x-admin.kpi :label="$label" :icon="$icon" :value="Money::list($sum['amounts'])" :note="number_format($sum['count']).' '.Str::plural('milestone', $sum['count']).(count($sum['amounts']) > 1 ? ' · about '.Money::format(round($sum['rupees']), 'PKR').' together' : '')" :url="route('admin.payments.index', array_filter(['status' => $status] + request()->only(['q', 'currency', 'user', 'from', 'to'])))" />
  @endforeach
</div>
<div class="card card--flush">
  <form class="adm-filters" data-auto>
    @if (request('user'))<input type="hidden" name="user" value="{{ (int) request('user') }}">@endif
    <x-admin.search placeholder="Title or person" :clear="route('admin.payments.index')" :keys="['q', 'status', 'currency', 'user', 'from', 'to']">
    <select class="select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (\App\Http\Controllers\Admin\PaymentController::STATES as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
    <select class="select" name="currency" aria-label="Currency"><option value="">All currencies</option>@foreach (config('marketplace.currencies') as $code => $info)<option value="{{ $code }}" @selected(request('currency') === $code)>{{ $code }}</option>@endforeach</select>
    <div class="adm-dates"><label class="adm-date">Approved from<input class="input" type="date" name="from" value="{{ request('from') }}" max="{{ today()->toDateString() }}"></label>
    <label class="adm-date">to<input class="input" type="date" name="to" value="{{ request('to') }}" max="{{ today()->toDateString() }}"></label></div>
    </x-admin.search>
  </form>
  @if ($milestones->isEmpty())
    <x-empty icon="bi-cash-stack" title="No milestones found" text="Fixed-price contracts have milestones. Try another search or clear the filters." />
  @else
    <p class="adm-count">{{ number_format($milestones->total()) }} {{ Str::plural('milestone', $milestones->total()) }}</p>
    <x-admin.milestones :milestones="$milestones" />
    {{ $milestones->links() }}
  @endif
</div>
@endsection
