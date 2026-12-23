@php $who = auth('web')->user(); @endphp
<footer class="flf">
  <div class="container flf__top">
    <div class="flf__brand"><img src="{{ asset_v('images/logo-wordmark.png') }}" alt="iWork4Sindh"><span class="flh__tag">Freelancing</span><p>A freelance marketplace built for Sindh and open to the world, by iWork4Sindh.</p></div>
    <div><h3>For clients</h3><a href="{{ route('guide') }}#client">How to hire</a><a href="{{ route('find-talent') }}">Find talent</a>@unless ($who?->isFreelancer())<a href="{{ $who ? route('post-project') : route('signup', ['role' => 'client']) }}">Post a project</a>@endunless</div>
    <div><h3>For freelancers</h3><a href="{{ route('guide') }}#freelancer">How to find work</a><a href="{{ route('find-work') }}">Find projects</a>@unless ($who?->isClient())<a href="{{ $who ? route('freelancer.profile.edit') : route('signup', ['role' => 'freelancer']) }}">{{ $who ? 'Edit my profile' : 'Create a profile' }}</a>@endunless</div>
    <div><h3>Help</h3><a href="{{ route('contact') }}">Help &amp; support</a><a href="{{ route('faq') }}">FAQ</a></div>
    <div><h3>iWork4Sindh</h3><a href="{{ route('terms') }}">Terms</a><a href="{{ route('privacy') }}">Privacy</a></div>
  </div>
  <div class="flf__bottom"><div class="container">© {{ date('Y') }} iWork4Sindh Freelancing · Information Department, Government of Sindh</div></div>
</footer>
