@php $contact = config('marketplace.contact'); @endphp
<footer class="site-footer">
  <div class="container footer-top">
    <div class="footer-brand">
      <img src="{{ asset_v('images/logo-wordmark.png') }}" alt="iWork4Sindh">
      <p>iWork4Sindh Freelancing connects clients and freelancers in Sindh and around the world, free of charge.</p>
      <div class="footer-contact"><a href="tel:{{ $contact['phone'] }}"><i class="bi bi-telephone"></i>Call Now: {{ $contact['phone'] }}</a></div>
      <div class="socials">
        <a href="{{ $contact['facebook'] }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
        <a href="{{ $contact['instagram'] }}" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
        <a href="{{ $contact['twitter'] }}" target="_blank" rel="noopener" aria-label="X / Twitter"><i class="bi bi-twitter-x"></i></a>
        <a href="{{ $contact['whatsapp'] }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
      </div>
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
      <span>© {{ date('Y') }} All rights reserved | Information Department, Government of Sindh</span>
      <div class="store-badges">
        <a href="{{ $contact['play_store'] }}" target="_blank" rel="noopener"><img src="{{ asset_v('images/google-play.png') }}" alt="Get it on Google Play"></a>
        <a href="{{ $contact['app_store'] }}" target="_blank" rel="noopener"><img src="{{ asset_v('images/app-store.png') }}" alt="Download on the App Store"></a>
      </div>
    </div>
  </div>
</footer>
<a class="wa-float" href="{{ $contact['whatsapp'] }}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><i class="bi bi-whatsapp"></i></a>
