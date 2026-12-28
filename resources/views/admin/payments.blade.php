@extends('layouts.admin')
@section('title', 'Milestones & payments')
@section('subtitle', 'Every step of every project, and how far it is. Clients pay freelancers directly, not through this website.')
@use('App\Support\Money')
@section('actions')
  @if (auth('admin')->user()->isSuper())<a class="btn btn-outline btn-sm" href="{{ route('admin.payments.export', request()->only(['q', 'status', 'currency', 'user', 'from', 'to'])) }}"><i class="bi bi-download"></i>Download CSV</a>@endif
@endsection
@section('content')
@php
  $url = fn (string $status) => route('admin.payments.index', array_filter(['status' => $status] + request()->only(['q', 'currency', 'user', 'from', 'to'])));
  $stage = fn (string $key, string $label, string $text) => [$key, $label, $text, $stages[$key], $url($key), request('status') === $key];
@endphp
<x-admin.stages title="All milestones together" :stages="[
  $stage('approved', 'Approved', 'The client said yes. Freelancers earned this.'),
  $stage('submitted', 'Waiting for review', 'Work is sent. The client has not answered yet.'),
  $stage('working', 'In progress', 'The freelancer is doing it now.'),
  $stage('pending', 'Not started', 'Comes after the milestone before it.'),
]" />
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
