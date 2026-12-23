@extends('layouts.admin')
@section('title', $service->title)
@section('subtitle', 'By '.$service->user->full_name.' · added '.$service->created_at->format('j M Y, g:i a'))
@section('crumb', 'Services')
@section('crumb-url', route('admin.services.index'))
@section('actions')
  @if ($service->isActive() && ! $service->user->isSuspended())<a class="btn btn-outline btn-sm" href="{{ $service->url }}" target="_blank" rel="noopener"><i class="bi bi-eye"></i>View on website</a>@endif
  @if ($service->isRemoved())
    <form method="post" action="{{ route('admin.services.restore', $service) }}" data-confirm="Put this service back on the website?">@csrf<button class="btn btn-green btn-sm" type="submit"><i class="bi bi-arrow-counterclockwise"></i>Restore</button></form>
  @else
    <button class="btn btn-danger btn-sm" type="button" data-modal-open="remove"><i class="bi bi-slash-circle"></i>Remove</button>
  @endif
@endsection
@section('content')
@if ($service->isRemoved())<div class="adm-alert adm-alert--bad"><i class="bi bi-slash-circle"></i><div>Removed on {{ $service->removed_at?->format('j M Y, g:i a') }}. Reason: {{ $service->removed_reason }}</div></div>@endif
@if ($service->user->isSuspended())<div class="adm-alert adm-alert--bad"><i class="bi bi-person-slash"></i><div>The freelancer’s account is suspended, so this service is hidden from the website.</div></div>@endif
<div class="adm-cols">
  <div class="stack">
    <div class="card">
      <div class="row-between mb-6"><h2 class="card-title mb-0">Details</h2><span class="fl-status fl-status--{{ $service->status_class }}">{{ $service->status_label }}</span></div>
      <dl class="adm-dl">
        <dt>Freelancer</dt><dd><a href="{{ route('admin.users.show', $service->user) }}">{{ $service->user->full_name }}</a> <span class="text-muted">{{ $service->user->email }}</span></dd>
        <dt>Category</dt><dd>{{ $service->category->name }}</dd>
        <dt>Skills</dt><dd>@foreach ($service->skills as $skill)<span class="chip chip--sm">{{ $skill }}</span> @endforeach</dd>
        @foreach ($service->packages as $package)
          <dt>{{ $package['name'] }}</dt><dd><b>{{ $service->priceOf($package) }}</b> · {{ \App\Models\Service::daysLabel($package['days']) }} · {{ \App\Models\Service::revisionsLabel($package['revisions']) }}<br>{{ $package['description'] }}@if ($package['features'])<br><span class="text-muted">{{ implode(', ', $package['features']) }}</span>@endif</dd>
        @endforeach
        <dt>Orders</dt><dd>{{ number_format($service->orders_count) }} done @if ($service->reviews_count)· {{ number_format($service->rating, 1) }} from {{ $service->reviews_count }} {{ Str::plural('review', $service->reviews_count) }}@endif</dd>
        <dt>Last changed</dt><dd>{{ $service->updated_at->format('j M Y, g:i a') }}</dd>
      </dl>
    </div>
    <div class="card"><h2 class="card-title">Pictures</h2><div class="fl-pf__pics">@foreach ($service->image_urls as $image)<a href="{{ $image }}" target="_blank" rel="noopener"><img src="{{ $image }}" alt="Picture {{ $loop->iteration }}" loading="lazy" style="width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 10px;"></a>@endforeach</div></div>
    <div class="card"><h2 class="card-title">Description</h2><x-rich :value="$service->description" />
      @if ($service->needs)<h3 class="mt-6">Asks the client for</h3><x-rich :value="$service->needs" />@endif
      @foreach ($service->faqs ?? [] as $faq)<h3 class="mt-6">{{ $faq['question'] }}</h3><x-rich :value="$faq['answer']" />@endforeach
    </div>
  </div>
  <aside class="card"><h2 class="card-title tag-title">Admin history</h2>
    @if ($history->isEmpty())<p class="text-muted mb-0">No admin has changed this service.</p>@else
      <ul class="adm-log">@foreach ($history as $entry)<li>{{ $entry->description }}<small>{{ $entry->admin?->name ?? 'Deleted admin' }} · {{ $entry->created_at->format('j M Y, g:i a') }}</small></li>@endforeach</ul>
    @endif
  </aside>
</div>
<x-admin.modal id="remove" title="Remove this service" :action="route('admin.services.remove', $service)" submit="Remove service" danger>
  <p class="text-muted mb-0">Clients no longer find or order it. Orders already sent go on. You can restore it at any time.</p>
  <div class="field"><label class="label" for="reason">Reason (the freelancer sees this) <span class="req">*</span></label><textarea class="textarea" id="reason" name="reason" rows="3" minlength="5" maxlength="500" required></textarea></div>
</x-admin.modal>
@endsection
