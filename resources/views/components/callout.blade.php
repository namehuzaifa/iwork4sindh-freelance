@props(['tone' => 'info', 'icon' => 'bi-info-circle', 'title', 'meta' => null])
{{-- Something that needs the reader's attention: a declined offer, work to review, changes to make. Tones: info, warn, bad, good --}}
<div {{ $attributes->class(['fl-callout', "fl-callout--{$tone}"]) }} role="status">
  <span class="fl-callout__icon" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
  <div class="break-anywhere">
    <p class="fl-callout__title">{{ $title }}</p>
    @if ($meta)<p class="fl-callout__meta">{{ $meta }}</p>@endif
    {{ $slot }}
    @isset($actions)<div class="fl-callout__actions">{{ $actions }}</div>@endisset
  </div>
</div>
