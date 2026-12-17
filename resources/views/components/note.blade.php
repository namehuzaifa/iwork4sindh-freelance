@props(['icon' => 'bi-check-circle-fill'])
<div {{ $attributes->class('fl-note mb-6') }} role="status"><i class="bi {{ $icon }}"></i><div>{{ $slot }}</div></div>
