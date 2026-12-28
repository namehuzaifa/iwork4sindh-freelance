@props(['entries', 'none' => 'No admin has changed this.'])
@if ($entries->isEmpty())<p class="text-muted mb-0">{{ $none }}</p>@else
  <ul class="adm-log">@foreach ($entries as $entry)<li>{{ $entry->description }}<small>{{ $entry->admin?->name ?? 'Deleted admin' }} · {{ $entry->created_at->format('j M Y, g:i a') }}</small></li>@endforeach</ul>
@endif
