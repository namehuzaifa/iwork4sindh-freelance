@extends('layouts.admin')
@section('title', 'Bids')
@section('subtitle', 'Proposals that freelancers sent to projects.')
@section('content')
<div class="card card--flush">
  <nav class="adm-tabs" aria-label="Status">
    @foreach (['' => 'All'] + \App\Http\Controllers\Admin\BidController::STATES as $value => $label)<a href="{{ route('admin.bids.index', array_filter(['status' => $value, 'user' => request('user'), 'project' => request('project')])) }}" @class(['is-active' => (string) request('status') === $value])>{{ $label }} <b>{{ number_format($counts[$value ?: 'all']) }}</b></a>@endforeach
  </nav>
  <form class="adm-filters">
    @foreach (['status', 'user', 'project'] as $key)@if (request()->filled($key))<input type="hidden" name="{{ $key }}" value="{{ request($key) }}">@endif @endforeach
    <x-admin.search placeholder="Project, freelancer or email" :clear="route('admin.bids.index', array_filter(['status' => request('status')]))" :keys="['q', 'user', 'project']"></x-admin.search>
  </form>
  @if ($bids->isEmpty())
    <x-empty icon="bi-send" title="No bids found" text="Try another search or clear the filters." />
  @else
    <p class="adm-count">{{ number_format($bids->total()) }} {{ Str::plural('bid', $bids->total()) }}</p>
    <x-admin.bids :bids="$bids" />
    {{ $bids->links() }}
  @endif
</div>
@endsection
