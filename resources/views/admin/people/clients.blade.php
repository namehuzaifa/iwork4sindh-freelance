@extends('layouts.admin')
@section('title', 'Clients')
@section('subtitle', 'What each client posts, whom they hire and what they have paid.')
@use('App\Support\Money')
@section('actions')
  @if (auth('admin')->user()->isSuper())<a class="btn btn-outline btn-sm" href="{{ route('admin.people.export', ['clients'] + request()->only(['q', 'category', 'busy'])) }}"><i class="bi bi-download"></i>Download CSV</a>@endif
@endsection
@section('content')
<div class="card card--flush">
  <form class="adm-filters" data-auto>
    <x-admin.search placeholder="Name, business, email or phone" :clear="route('admin.clients')" :keys="['q', 'category', 'busy', 'sort']">
    <select class="select" name="busy" aria-label="Activity"><option value="">Any activity</option>@foreach (\App\Http\Controllers\Admin\PeopleController::CLIENT_BUSY as $value => [$label])<option value="{{ $value }}" @selected(request('busy') === $value)>{{ $label }}</option>@endforeach</select>
    <select class="select" name="sort" aria-label="Order"><option value="">Newest first</option>@foreach (\App\Services\Admin\People::CLIENT_SORTS as $value => [$label])<option value="{{ $value }}" @selected(request('sort') === $value)>{{ $label }}</option>@endforeach</select>
    </x-admin.search>
  </form>
  @if ($people->isEmpty())
    <x-empty icon="bi-people" title="No clients found" text="Try another search or clear the filters." />
  @else
    <p class="adm-count">{{ number_format($people->total()) }} {{ Str::plural('client', $people->total()) }}. “Paid” is the approved milestones, about, in rupees.</p>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Client</th><th>Projects</th><th>Bids received</th><th>Contracts</th><th>Milestones approved</th><th class="num">Paid</th><th>Rating</th><th>Last online</th></tr></thead>
      <tbody>
        @foreach ($people as $user)
          <tr>
            <td><div class="t-title"><x-avatar :user="$user" /><div><strong><a href="{{ route('admin.users.show', $user) }}">{{ $user->display_name }}</a></strong><span>{{ implode(' · ', array_filter([$user->clientProfile?->industry, $user->location])) ?: $user->email }}</span>@if ($user->isSuspended() || ! $user->email_verified_at)<div><x-admin.status :user="$user" /></div>@endif</div></div></td>
            <td class="nowrap"><b>{{ number_format($user->projects_count) }}</b> posted<small class="adm-line">{{ number_format($user->open_projects) }} open</small></td>
            <td>{{ number_format($user->bids_count) }}</td>
            <td class="nowrap"><b>{{ number_format($user->active_contracts) }}</b> active<small class="adm-line">{{ number_format($user->completed_contracts) }} completed</small></td>
            <td><x-admin.progress :done="$user->approved_milestones" :total="$user->all_milestones" :note="$user->waiting_milestones ? $user->waiting_milestones.' to review' : null" /></td>
            <td class="num nowrap"><b>{{ $user->earned ? Money::format(round($user->earned), 'PKR') : '—' }}</b></td>
            <td class="nowrap">@if ($user->reviews_count)<i class="bi bi-star-fill adm-star"></i> <b>{{ number_format($user->rating, 1) }}</b> <span class="text-muted">({{ $user->reviews_count }})</span>@else<span class="adm-none">—</span>@endif</td>
            <td class="nowrap">{{ $user->last_seen_at?->diffForHumans() ?? 'Never' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $people->links() }}
  @endif
</div>
@endsection
