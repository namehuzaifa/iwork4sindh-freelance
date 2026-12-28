<div class="topbar">
  <div class="container">
    <div class="topbar__left">
      @if (site('owner'))<div class="topbar__gov"><i class="bi bi-bank2"></i> Powered by <strong>{{ site('owner') }}</strong></div>@endif
      @if (site('program_label') && site('program_url'))<div class="topbar__programs"><a class="prog-btn prog-btn--pink" href="{{ site('program_url') }}" target="_blank" rel="noopener"><i class="bi bi-scooter"></i>{{ site('program_label') }}</a></div>@endif
    </div>
    @if (site('phone'))<div class="topbar__links"><a href="tel:{{ site('phone') }}"><i class="bi bi-telephone"></i>{{ site('phone') }}</a></div>@endif
  </div>
</div>
<header class="site-header" id="siteHeader">
  <div class="container">
    <a href="{{ route('home') }}" class="brand" aria-label="{{ site('name') }} home"><img src="{{ app(\App\Support\Site::class)->image('logo') }}" alt="{{ site('name') }}"></a>
    <nav class="nav" aria-label="Main"><a href="{{ route('home') }}" class="nav-feature"><i class="bi bi-laptop"></i>{{ site('product') ?: site('name') }}<span class="nav-new">New</span></a></nav>
    <div class="header-actions">
      @auth
        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm"><i class="bi bi-grid-1x2"></i>Dashboard</a>
      @else
        <a href="{{ route('login') }}" class="btn btn-ghost btn-sm signin-btn" aria-label="Sign In"><i class="bi bi-person-circle"></i><span>Sign In</span></a>
        <a href="{{ route('signup', ['role' => 'client']) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i>Post Project</a>
      @endauth
      <button class="btn btn-outline btn-sm btn-icon menu-toggle" id="menuToggle" aria-label="Open menu" aria-expanded="false" aria-controls="drawer"><i class="bi bi-list"></i></button>
    </div>
  </div>
</header>
<div class="drawer" id="drawer" aria-hidden="true">
  <div class="drawer__scrim" data-close></div>
  <aside class="drawer__panel" role="dialog" aria-label="Menu">
    <div class="drawer__head"><img class="drawer__logo" src="{{ app(\App\Support\Site::class)->image('logo') }}" alt="{{ site('name') }}"><button class="btn btn-ghost btn-sm btn-icon" data-close aria-label="Close menu"><i class="bi bi-x-lg"></i></button></div>
    <nav class="drawer__nav" aria-label="Mobile">
      <a href="{{ route('home') }}"><i class="bi bi-laptop"></i>{{ site('product') ?: site('name') }}</a>
      <a href="{{ route('faq') }}"><i class="bi bi-question-circle"></i>FAQ</a>
      <a href="{{ route('contact') }}"><i class="bi bi-envelope"></i>Contact</a>
    </nav>
    <div class="drawer__foot">
      @auth
        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-block">Dashboard</a>
      @else
        <a href="{{ route('signup') }}" class="btn btn-primary btn-block">Sign up</a>
        <a href="{{ route('login') }}" class="btn btn-outline btn-block">Sign In</a>
      @endauth
    </div>
  </aside>
</div>
