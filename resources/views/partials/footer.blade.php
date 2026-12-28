@php $who = auth('web')->user(); @endphp
<footer class="flf">
  <div class="container flf__top">
    <div class="flf__brand"><img src="{{ app(\App\Support\Site::class)->has('logo_dark') ? app(\App\Support\Site::class)->image('logo_dark') : app(\App\Support\Site::class)->image('logo') }}" alt="{{ site('name') }}">@if (site('product'))<span class="flh__tag">{{ site('product') }}</span>@endif<p>{{ site('footer_about') }}</p><x-socials /></div>
    <div><h3>For clients</h3><a href="{{ route('guide') }}#client">How to hire</a><a href="{{ route('find-talent') }}">Find talent</a>@unless ($who?->isFreelancer())<a href="{{ $who ? route('post-project') : route('signup', ['role' => 'client']) }}">Post a project</a>@endunless</div>
    <div><h3>For freelancers</h3><a href="{{ route('guide') }}#freelancer">How to find work</a><a href="{{ route('find-work') }}">Find projects</a>@unless ($who?->isClient())<a href="{{ $who ? route('freelancer.profile.edit') : route('signup', ['role' => 'freelancer']) }}">{{ $who ? 'Edit my profile' : 'Create a profile' }}</a>@endunless</div>
    <div><h3>Help</h3><a href="{{ route('contact') }}">Help &amp; support</a><a href="{{ route('faq') }}">FAQ</a></div>
    <div><h3>{{ site('name') }}</h3><a href="{{ route('terms') }}">Terms</a><a href="{{ route('privacy') }}">Privacy</a></div>
  </div>
  <div class="flf__bottom"><div class="container">© {{ date('Y') }} {{ site('full_name') }}@if (site('owner')) · {{ site('owner') }}@endif</div></div>
</footer>
