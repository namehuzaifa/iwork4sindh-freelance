@php
  $me = auth()->user();
  $minimal ??= false;
  // Services are part of each profile; an admin can also give them their own page
  $servicesItem = site('services_page') ? [['Browse services', 'Fixed prices, ready to order', 'services', 'bi-bag-check']] : [];
  // [label, description, route, icon, query]
  $menu = match ($me?->role) {
      'freelancer' => [
          ['Find Work', [
              ['Find work', 'Projects matched to your skills', 'find-work', 'bi-search'],
              ['Saved projects', 'Projects you saved for later', 'saved', 'bi-heart'],
              ['Proposals', 'Your proposals, invitations and orders', 'proposals', 'bi-file-earmark-text'],
              ['Your profile', 'Improve your profile to get hired faster', 'freelancer.profile.edit', 'bi-person-vcard'],
          ]],
          ['My Jobs', [
              ['Dashboard', 'Overview of your freelance work', 'dashboard', 'bi-grid-1x2'],
              ['Active project workspace', 'Milestones, files and activity', 'workspace', 'bi-kanban'],
          ]],
      ],
      'client' => [
          ['Hire Talent', [
              ['Post a project', 'Describe your project and get proposals', 'post-project', 'bi-plus-square'],
              ['Search talent', 'Find and invite freelancers', 'find-talent', 'bi-people'],
              ...$servicesItem,
              ['Saved talent', 'Freelancers you bookmarked', 'saved', 'bi-heart'],
          ]],
          ['Manage Work', [
              ['Dashboard', 'Projects, proposals and hires', 'dashboard', 'bi-grid-1x2'],
              ['Active project workspace', 'Review milestones and files', 'workspace', 'bi-kanban'],
          ]],
      ],
      default => [
          ['Find Talent', [
              ['Post a project & get proposals', 'Tell us what you need — freelancers can apply', 'signup', 'bi-megaphone', ['role' => 'client']],
              ['Browse talent', 'Search freelancers by skill, rating and country', 'find-talent', 'bi-people'],
              ...$servicesItem,
          ]],
          ['Find Work', [
              ['Find projects', 'Browse the latest freelance projects worldwide', 'find-work', 'bi-search'],
              ['Create a freelancer profile', 'Show your skills and start getting invited', 'signup', 'bi-person-plus', ['role' => 'freelancer']],
          ]],
          ['How it works', 'guide'],
      ],
  };
  // Messages appear once the person has a chat, i.e. after a first bid was accepted (as in the prototype)
  if ($me && (\App\Models\Conversation::of($me)->exists() || \App\Models\Contract::of($me)->exists())) {
      $menu[] = ['Messages', 'messages'];
      $unreadMessages = $me->unreadMessageCount();
  }
  $unreadNotices = $me?->unreadNotificationCount() ?? 0;
  $unreadMessages ??= 0;
  $countBadge = fn (int $n, bool $live = false) => new \Illuminate\Support\HtmlString('<span class="fl-count"'.($live ? ' data-msg-count' : '').($n ? '' : ' hidden').'>'.($n > 99 ? '99+' : $n).'</span>');
  $isActive = fn ($target) => is_array($target)
      ? collect($target)->contains(fn ($item) => request()->routeIs($item[2]) && $item[2] !== 'signup')
      : request()->routeIs($target);
@endphp
<header class="flh" id="flHeader">
  <div class="container flh__in">
    <a class="flh__brand" href="{{ route($me ? 'dashboard' : 'home') }}" aria-label="{{ site('full_name') }} home"><x-logo />@if (site('product'))<span class="flh__tag">{{ site('product') }}</span>@endif</a>
    @unless ($minimal)
      <nav class="flh__nav" aria-label="Freelancing">
        @foreach ($menu as [$label, $target])
          @if (is_array($target))
            <div class="flh__item">
              <button type="button" class="flh__link @if ($isActive($target)) is-active @endif" aria-expanded="false" aria-controls="dd{{ $loop->index }}" data-dd>{{ $label }}<i class="bi bi-chevron-down"></i></button>
              <div class="flh__dd" id="dd{{ $loop->index }}" hidden>
                @foreach ($target as $item)
                  <a href="{{ route($item[2], $item[4] ?? []) }}"><span class="icon-box"><i class="bi {{ $item[3] }}"></i></span><span><strong>{{ $item[0] }}</strong><small>{{ $item[1] }}</small></span></a>
                @endforeach
              </div>
            </div>
          @else
            <a class="flh__link @if ($isActive($target)) is-active @endif" href="{{ route($target) }}">{{ $label }}@if ($target === 'messages') {{ $countBadge($unreadMessages, true) }}<span class="sr-only">{{ $unreadMessages ? " ({$unreadMessages} unread)" : '' }}</span>@endif</a>
          @endif
        @endforeach
      </nav>
      <form class="flh__search" role="search" action="{{ route($me?->isFreelancer() ? 'find-work' : 'find-talent') }}">
        <i class="bi bi-search"></i>
        <label class="sr-only" for="flQ">Search</label>
        <input id="flQ" name="q" type="search" placeholder="{{ $me ? ($me->isClient() ? 'Search talent' : 'Search projects') : 'Search' }}">
        @guest
          <label class="sr-only" for="flWhat">Search in</label>
          <select id="flWhat"><option value="{{ route('find-talent') }}">Talent</option>@if (site('services_page'))<option value="{{ route('services') }}">Services</option>@endif<option value="{{ route('find-work') }}">Projects</option></select>
        @endguest
      </form>
    @endunless
    <div class="flh__right">
      @if ($minimal)
        <a class="flh__login" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i> Back to Freelancing</a>
      @elseif ($me)
        <x-theme-toggle class="flh__icon" />
        <a class="flh__icon" href="{{ route('notifications') }}" aria-label="Notifications{{ $unreadNotices ? " ({$unreadNotices} new)" : '' }}"><i class="bi bi-bell"></i>@if ($unreadNotices)<span class="fl-dot"></span>@endif</a>
        <div class="fl-menu-wrap">
          <button class="flh__me" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="meMenu" aria-label="Account menu" data-dd><x-avatar :user="$me" size="me" /></button>
          <div class="fl-menu" id="meMenu" hidden>
            <div class="fl-menu__head"><x-avatar :user="$me" size="me" /><div><strong>{{ $me->display_name }}</strong><small>{{ ucfirst($me->role) }} account</small></div></div>
            @if ($me->hasProfile())
              <a href="{{ $me->profile_url }}"><i class="bi bi-person"></i>Your public profile</a>
            @endif
            <a href="{{ $me->edit_profile_url }}"><i class="bi bi-pencil-square"></i>Edit profile</a>
            <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2"></i>Dashboard</a>
            @if (\App\Support\Identity::on())<a href="{{ route('identity') }}"><i class="bi bi-person-vcard"></i>Identity verification</a>@endif
            <a href="{{ route('settings') }}"><i class="bi bi-gear"></i>Settings</a>
            <hr>
            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" data-logout><i class="bi bi-box-arrow-right"></i>Log out</button></form>
          </div>
        </div>
      @else
        @if (\App\Support\Theme::hasDark())<x-theme-toggle class="flh__icon" />@endif
        <a class="flh__login" href="{{ route('login') }}">Log in</a>
        <a class="btn btn-primary btn-sm" href="{{ route('signup') }}">Sign up</a>
      @endif
    </div>
    @unless ($minimal)
      <button class="flh__burger" type="button" id="flBurger" aria-label="Open menu" aria-expanded="false" aria-controls="flMobile"><i class="bi bi-list"></i></button>
    @endunless
  </div>
  @unless ($minimal)
    <div class="flh__mobile" id="flMobile" hidden>
      @foreach ($menu as [$label, $target])
        @if (is_array($target))
          <div class="flh__mgroup"><span>{{ $label }}</span>
            @foreach ($target as $item)
              <a href="{{ route($item[2], $item[4] ?? []) }}"><i class="bi {{ $item[3] }}"></i>{{ $item[0] }}</a>
            @endforeach
          </div>
        @else
          <a href="{{ route($target) }}">{{ $label }}@if ($target === 'messages') {{ $countBadge($unreadMessages, true) }}@endif</a>
        @endif
      @endforeach
      @auth
        <a href="{{ route('notifications') }}"><i class="bi bi-bell"></i>Notifications {{ $countBadge($unreadNotices) }}</a>
        @if (\App\Support\Identity::on())<a href="{{ route('identity') }}"><i class="bi bi-person-vcard"></i>Identity verification</a>@endif
        <a href="{{ route('settings') }}"><i class="bi bi-gear"></i>Settings</a>
      @endauth
      @if (\App\Support\Theme::hasDark())<x-theme-toggle label />@endif
      <div class="flh__mfoot">
        @auth
          <a class="btn btn-outline btn-block" href="{{ route('dashboard') }}">Dashboard</a>
          <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-block" type="submit">Log out</button></form>
        @else
          <a class="btn btn-outline btn-block" href="{{ route('login') }}">Log in</a><a class="btn btn-primary btn-block" href="{{ route('signup') }}">Sign up</a>
        @endauth
      </div>
    </div>
  @endunless
</header>
