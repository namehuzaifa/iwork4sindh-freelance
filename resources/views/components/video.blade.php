@props(['id', 'title'])
{{-- YouTube is only contacted for the player after a click (public/assets/js/app.js). --}}
<a {{ $attributes->class('fl-video') }} href="{{ \App\Support\YouTube::address($id) }}" target="_blank" rel="noopener" data-video="{{ $id }}" aria-label="Play: {{ $title }}">
  <img src="https://i.ytimg.com/vi/{{ $id }}/hqdefault.jpg" alt="" loading="lazy"><span class="fl-video__play"><i class="bi bi-play-fill"></i></span>
</a>
