<footer class="site-footer">
  <div class="container footer-top">
    <div class="footer-brand">
      <img src="{{ app(\App\Support\Site::class)->has('logo_dark') ? app(\App\Support\Site::class)->image('logo_dark') : app(\App\Support\Site::class)->image('logo') }}" alt="{{ site('name') }}">
      <p>{{ site('footer_about') }}</p>
      @if (site('phone'))<div class="footer-contact"><a href="tel:{{ site('phone') }}"><i class="bi bi-telephone"></i>Call Now: {{ site('phone') }}</a></div>@endif
      <x-socials />
    </div>
    <div class="footer-col"><h3>Company</h3><ul><li><a href="{{ route('contact') }}">Contact</a></li></ul></div>
    <div class="footer-col"><h3>For freelancers</h3><ul>
      <li><a href="{{ route('find-work') }}">Find Projects</a></li>
      <li><a href="{{ route('signup', ['role' => 'freelancer']) }}">Create a Profile</a></li>
      <li><a href="{{ route('guide') }}#freelancer">How to Find Work</a></li></ul></div>
    <div class="footer-col"><h3>For clients</h3><ul>
      <li><a href="{{ route('find-talent') }}">Find Talent</a></li>
      <li><a href="{{ route('signup', ['role' => 'client']) }}">Post a Project</a></li>
      <li><a href="{{ route('guide') }}#client">How to Hire</a></li></ul></div>
    <div class="footer-col"><h3>Support</h3><ul>
      <li><a href="{{ route('faq') }}">FAQ</a></li>
      <li><a href="{{ route('privacy') }}">Privacy Policy</a></li>
      <li><a href="{{ route('terms') }}">Terms &amp; Conditions</a></li></ul></div>
  </div>
  <div class="footer-bottom">
    <div class="container">
      <span>© {{ date('Y') }} {{ site('full_name') }}@if (site('owner')) · {{ site('owner') }}@endif</span>
      <div class="store-badges">
        @if (site('play_store'))<a href="{{ site('play_store') }}" target="_blank" rel="noopener"><img src="{{ asset_v('images/google-play.png') }}" alt="Get it on Google Play"></a>@endif
        @if (site('app_store'))<a href="{{ site('app_store') }}" target="_blank" rel="noopener"><img src="{{ asset_v('images/app-store.png') }}" alt="Download on the App Store"></a>@endif
      </div>
    </div>
  </div>
</footer>
@if (site('whatsapp') && site('whatsapp_button'))<a class="wa-float" href="{{ site('whatsapp') }}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
