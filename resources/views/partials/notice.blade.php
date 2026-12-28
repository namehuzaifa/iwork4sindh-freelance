@if (site('notice_on') && filled(site('notice_text')))
  <div class="site-notice site-notice--{{ site('notice_tone') }}" role="note"><div class="container">{{ site('notice_text') }}@if (filled(site('notice_link'))) <a href="{{ site('notice_link') }}">{{ site('notice_label') ?: 'Read more' }}</a>@endif</div></div>
@endif
