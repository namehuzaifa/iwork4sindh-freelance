@extends('layouts.admin')
@section('title', 'Freelancers')
@section('subtitle', 'What each freelancer bids on, works on and has earned.')
@use('App\Support\Money')
@section('actions')
  @if (auth('admin')->user()->isSuper())<a class="btn btn-outline btn-sm" href="{{ route('admin.people.export', ['freelancers'] + request()->only(['q', 'status', 'country', 'category', 'busy'])) }}"><i class="bi bi-download"></i>Download CSV</a>@endif
@endsection
@section('content')
<div class="card card--flush">
  <nav class="adm-tabs" aria-label="Status">
    @foreach (['' => 'All'] + \App\Http\Controllers\Admin\PeopleController::STATUSES as $value => $label)<a href="{{ route('admin.freelancers', array_filter(['status' => $value] + request()->only(['q', 'country', 'category', 'busy', 'sort']))) }}" @class(['is-active' => $status === $value]) @if ($status === $value) aria-current="page" @endif>{{ $label }} <b>{{ number_format($counts[$value]) }}</b></a>@endforeach
  </nav>
  <form class="adm-filters" data-auto>
    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <x-admin.search placeholder="Name, email or phone" :clear="route('admin.freelancers', array_filter(['status' => $status]))" :keys="['q', 'country', 'category', 'busy', 'sort']">
    <select class="select" name="category" aria-label="Category"><option value="">All categories</option>@foreach ($categories as $id => $name)<option value="{{ $id }}" @selected((int) request('category') === $id)>{{ $name }}</option>@endforeach</select>
    <select class="select" name="busy" aria-label="Activity"><option value="">Any activity</option>@foreach (\App\Http\Controllers\Admin\PeopleController::FREELANCER_BUSY as $value => [$label])<option value="{{ $value }}" @selected(request('busy') === $value)>{{ $label }}</option>@endforeach</select>
    <x-country-filter :counts="$countries" :selected="(string) request('country')" any="All countries" found="Freelancers from" />
    <select class="select" name="sort" aria-label="Order"><option value="">Newest first</option>@foreach (\App\Services\Admin\People::FREELANCER_SORTS as $value => [$label])<option value="{{ $value }}" @selected(request('sort') === $value)>{{ $label }}</option>@endforeach</select>
    </x-admin.search>
  </form>
  @if ($people->isEmpty())
    <x-empty icon="bi-people" title="No freelancers found" text="Try another search or clear the filters." />
  @else
    <p class="adm-count">{{ number_format($people->total()) }} {{ Str::plural('freelancer', $people->total()) }}. “Earned” is the approved milestones, about, in rupees.</p>
    <div class="table-wrap"><table class="table table--people">
      <thead><tr><th>Freelancer</th><th>Bids</th><th>Contracts</th><th>Milestones done</th><th class="num">Earned</th><th>Rating</th><th>Last online</th><th class="num">Actions</th></tr></thead>
      <tbody>
        @foreach ($people as $user)
          <tr>
            <td><div class="t-title"><x-avatar :user="$user" /><div><strong><a href="{{ route('admin.users.show', $user) }}">{{ $user->display_name }}</a></strong><span>{{ $user->freelancerProfile?->title ?? $user->email }}</span>@if ($user->isSuspended() || ! $user->email_verified_at)<div><x-admin.status :user="$user" /></div>@endif</div></div></td>
            <td class="nowrap"><b>{{ number_format($user->bids_count) }}</b> sent<small class="adm-line">{{ number_format($user->won_count) }} won</small></td>
            <td class="nowrap"><b>{{ number_format($user->active_contracts) }}</b> active<small class="adm-line">{{ number_format($user->completed_contracts) }} completed</small></td>
            <td><x-admin.progress :done="$user->approved_milestones" :total="$user->all_milestones" :note="$user->waiting_milestones ? $user->waiting_milestones.' waiting for approval' : null" /></td>
            <td class="num nowrap"><b>{{ $user->earned ? Money::format(round($user->earned), 'PKR') : '—' }}</b></td>
            <td class="nowrap">@if ($user->reviews_count)<i class="bi bi-star-fill adm-star"></i> <b>{{ number_format($user->rating, 1) }}</b> <span class="text-muted">({{ $user->reviews_count }})</span>@else<span class="adm-none">—</span>@endif</td>
            <td class="nowrap">{{ $user->last_seen_at?->diffForHumans(short: true) ?? 'Never' }}</td>
            <td><div class="adm-actions"><x-admin.person-actions :user="$user" row /></div></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $people->links() }}
  @endif
</div>
<x-admin.suspend />
@endsection
