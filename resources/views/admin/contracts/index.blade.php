@extends('layouts.admin')
@section('title', 'Contracts')
@section('subtitle', 'Work agreed between clients and freelancers. Open one to help when something goes wrong.')
@section('content')
<div class="card card--flush">
  <form class="adm-filters" data-auto>
    @if (request('user'))<input type="hidden" name="user" value="{{ (int) request('user') }}">@endif
    <x-admin.search placeholder="Title, client or freelancer" :clear="route('admin.contracts.index')" :keys="['q', 'status', 'user']">
    <select class="select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (\App\Models\Contract::STATUSES as $value => [$label])<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
    </x-admin.search>
  </form>
  @if ($contracts->isEmpty())
    <x-empty icon="bi-kanban" title="No contracts found" text="A contract starts when a client accepts a bid." />
  @else
    <p class="adm-count">{{ number_format($contracts->total()) }} {{ Str::plural('contract', $contracts->total()) }}</p>
    <x-admin.contracts :contracts="$contracts" />
    {{ $contracts->links() }}
  @endif
</div>
@endsection
