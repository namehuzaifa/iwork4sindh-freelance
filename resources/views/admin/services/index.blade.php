@extends('layouts.admin')
@section('title', 'Services')
@section('subtitle', 'What freelancers offer at a fixed price. Remove anything that breaks the rules.')
@section('content')
<div class="card card--flush">
  <form class="adm-filters" data-auto>
    @if (request('freelancer'))<input type="hidden" name="freelancer" value="{{ (int) request('freelancer') }}">@endif
    <x-admin.search placeholder="Title, description or freelancer" :clear="route('admin.services.index')" :keys="['q', 'status', 'category', 'freelancer']">
    <select class="select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (\App\Models\Service::STATUSES as $value => [$label])<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
    <select class="select" name="category" aria-label="Category"><option value="">All categories</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->name }}</option>@endforeach</select>
    </x-admin.search>
  </form>
  @if ($services->isEmpty())
    <x-empty icon="bi-box-seam" title="No services found" text="Try another search or clear the filters." />
  @else
    <p class="adm-count">{{ number_format($services->total()) }} {{ Str::plural('service', $services->total()) }}</p>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Service</th><th>Category</th><th>From</th><th>Orders done</th><th>Status</th><th>Added</th><th><span class="sr-only">Open</span></th></tr></thead>
      <tbody>
        @foreach ($services as $service)
          <tr>
            <td style="min-width:260px"><div class="t-title"><div><strong><a href="{{ route('admin.services.show', $service) }}">{{ $service->title }}</a></strong><span>{{ $service->user->full_name }}</span></div></div></td>
            <td>{{ $service->category->name }}</td>
            <td class="nowrap">{{ $service->price_from_label }}</td>
            <td>{{ number_format($service->orders_count) }}</td>
            <td class="nowrap"><span class="fl-status fl-status--{{ $service->status_class }}">{{ $service->status_label }}</span></td>
            <td class="nowrap">{{ $service->created_at->format('j M Y') }}</td>
            <td><div class="adm-actions"><a class="btn btn-soft btn-sm" href="{{ route('admin.services.show', $service) }}">Open</a></div></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $services->links() }}
  @endif
</div>
@endsection
