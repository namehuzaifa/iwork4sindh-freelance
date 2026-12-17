@props(['icon' => 'bi-inbox', 'title', 'text' => ''])
<div class="fl-empty"><span class="icon-box"><i class="bi {{ $icon }}"></i></span><h3>{{ $title }}</h3><p>{{ $text }}</p>{{ $slot }}</div>
