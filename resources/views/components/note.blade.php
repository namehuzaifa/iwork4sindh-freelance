@props(['icon' => 'bi-check-circle-fill', 'warn' => false])
<div {{ $attributes->class(['fl-note mb-6', 'fl-note--warn' => $warn]) }} role="status"><i class="bi {{ $icon }}"></i><div>{{ $slot }}</div></div>
