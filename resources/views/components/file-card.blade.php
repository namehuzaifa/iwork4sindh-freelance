@props(['file', 'meta' => null, 'locked' => false])
{{-- One uploaded file with View (when a browser can show it) and Download. $locked: a visitor who has to log in first. --}}
<div class="fl-file fl-file--card"><i class="bi {{ $file->icon }}"></i>
  <div class="break-anywhere"><strong>{{ $file->name }}</strong><small>{{ $file->size_label }}{{ $meta ? ' · '.$meta : '' }}</small></div>
  <div class="fl-file__actions">
    @if ($locked)
      <a class="btn btn-outline btn-sm" href="{{ $file->url }}" aria-label="Log in to download {{ $file->name }}"><i class="bi bi-download"></i>Log in to download</a>
    @else
      @if ($file->view_url)<a class="btn btn-soft btn-sm" href="{{ $file->view_url }}" target="_blank" rel="noopener" aria-label="View {{ $file->name }}"><i class="bi bi-eye"></i>View</a>@endif
      <a class="btn btn-outline btn-sm" href="{{ $file->url }}" aria-label="Download {{ $file->name }}"><i class="bi bi-download"></i>Download</a>
    @endif
  </div>
</div>
