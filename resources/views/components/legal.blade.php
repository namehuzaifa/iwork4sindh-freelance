@props(['key'])
{{-- Terms or privacy policy: the text from the admin panel, or the one that came with the site. Its headings make the list beside it. --}}
@php
  $custom = site($key);
  $html = $custom ? (string) \App\Support\RichText::html($custom) : view("pages._{$key}")->render();
  $headings = [];
  $html = preg_replace_callback('#<h3>(.*?)</h3>#s', function ($m) use (&$headings) {
      $headings[] = html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5);

      return '<h3 id="s'.count($headings).'">'.$m[1].'</h3>';
  }, $html);
@endphp
<div @class(['container', 'split split--aside' => $headings, 'narrow' => ! $headings])>
  @if ($headings)<nav class="card toc" aria-label="On this page">@foreach ($headings as $heading)<a href="#s{{ $loop->iteration }}">{{ $heading }}</a>@endforeach</nav>@endif
  <article class="card prose legal">{!! $html !!}</article>
</div>
