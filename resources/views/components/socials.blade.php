{{-- Links to social media that have an address in Website > Site settings --}}
@php
  $links = array_filter([
      ['Facebook', 'bi-facebook', site('facebook')], ['Instagram', 'bi-instagram', site('instagram')], ['X / Twitter', 'bi-twitter-x', site('twitter')],
      ['LinkedIn', 'bi-linkedin', site('linkedin')], ['YouTube', 'bi-youtube', site('youtube')], ['TikTok', 'bi-tiktok', site('tiktok')], ['WhatsApp', 'bi-whatsapp', site('whatsapp')],
  ], fn ($link) => filled($link[2]));
@endphp
@if ($links)<div class="socials">@foreach ($links as [$name, $icon, $url])<a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ $name }}"><i class="bi {{ $icon }}"></i></a>@endforeach</div>@endif
