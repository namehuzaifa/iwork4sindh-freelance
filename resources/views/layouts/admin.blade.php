@extends('layouts.base')
@push('meta')<meta name="robots" content="noindex, nofollow">@endpush
@push('styles')<link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">@endpush
@push('scripts')<script src="{{ asset_v('js/admin.js') }}"></script>@endpush
@php
  $site = app(\App\Support\Site::class);
  $me = auth('admin')->user();
  $super = $me->isSuper();
  $person = request()->routeIs('admin.users.show') ? request()->route('user')?->role : null; // whose page is open
  $waiting = [
      'reports' => \App\Models\ContractReport::where('status', 'new')->count(),
      'skills' => \App\Models\Skill::where('is_approved', false)->count(),
      'messages' => \App\Models\ContactMessage::where('status', 'new')->count(),
  ];
  // Part => [[label, address, active pattern, icon, count], …]
  $menu = [
      '' => [['Dashboard', route('admin.dashboard'), 'admin.dashboard', 'bi-grid-1x2', 0]],
      'People' => [
          ['Freelancers', route('admin.freelancers'), $person === 'freelancer' ? 'admin.users.show' : 'admin.freelancers', 'bi-person-workspace', 0],
          ['Clients', route('admin.clients'), $person === 'client' ? 'admin.users.show' : 'admin.clients', 'bi-building', 0],
          ['All accounts', route('admin.users.index'), 'admin.users.index', 'bi-people', 0],
      ],
      'Work' => [
          ['Projects', route('admin.projects.index'), 'admin.projects.*', 'bi-megaphone', 0],
          ['Bids', route('admin.bids.index'), 'admin.bids.*', 'bi-send', 0],
          ['Contracts', route('admin.contracts.index'), 'admin.contracts.*', 'bi-kanban', 0],
          ['Earnings', route('admin.earnings'), 'admin.earnings', 'bi-graph-up-arrow', 0],
          ['Milestones & payments', route('admin.payments.index'), 'admin.payments.*', 'bi-cash-stack', 0],
          ['Services', route('admin.services.index'), 'admin.services.*', 'bi-box-seam', 0],
      ],
      'Trust' => [
          ['Reports', route('admin.reports.index'), 'admin.reports.*', 'bi-shield-exclamation', $waiting['reports']],
          ['Reviews', route('admin.reviews.index'), 'admin.reviews.*', 'bi-star', 0],
          ['Messages', route('admin.messages.index'), 'admin.messages.*', 'bi-envelope', $waiting['messages']],
      ],
      'Website' => array_filter([
          $super ? ['Site settings', route('admin.settings'), 'admin.settings*', 'bi-sliders', 0] : null,
          $super ? ['SEO', route('admin.seo'), 'admin.seo', 'bi-search-heart', 0] : null,
          $super ? ['Custom code', route('admin.code'), 'admin.code', 'bi-code-slash', 0] : null,
          ['Categories', route('admin.categories.index'), 'admin.categories.*', 'bi-tags', 0],
          ['Skills', route('admin.skills.index'), 'admin.skills.*', 'bi-stars', $waiting['skills']],
      ]),
      'Team' => $super ? [
          ['Admins', route('admin.admins.index'), 'admin.admins.*', 'bi-shield-lock', 0],
          ['Activity log', route('admin.activity'), 'admin.activity', 'bi-clock-history', 0],
      ] : [],
  ];
@endphp
@section('body')
<div class="adm">
  <aside class="adm__side" id="admSide">
    <a class="adm__brand" href="{{ route('admin.dashboard') }}"><img class="is-light-logo" src="{{ $site->image('logo') }}" alt="{{ site('name') }}"><img @class(['is-dark-logo', 'is-white' => $site->has('logo') && ! $site->has('logo_dark')]) src="{{ $site->image($site->has('logo_dark') ? 'logo_dark' : 'logo') }}" alt="{{ site('name') }}"><span>Admin</span></a>
    <nav aria-label="Admin">
      @foreach (array_filter($menu) as $part => $items)
        @if ($part)<h2>{{ $part }}</h2>@endif
        @foreach ($items as [$label, $url, $pattern, $icon, $count])
          <a href="{{ $url }}" @class(['is-active' => request()->routeIs($pattern)]) @if (request()->routeIs($pattern)) aria-current="page" @endif><i class="bi {{ $icon }}"></i>{{ $label }}@if ($count)<b aria-label="{{ $count }} waiting">{{ $count > 99 ? '99+' : $count }}</b>@endif</a>
        @endforeach
      @endforeach
    </nav>
    <a class="adm__site" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i>Open website</a>
  </aside>
  <div class="adm__scrim" id="admScrim" hidden></div>
  <div class="adm__main">
    <header class="adm__top">
      <button class="btn btn-ghost btn-icon adm__burger" type="button" id="admBurger" aria-label="Open menu" aria-expanded="false" aria-controls="admSide"><i class="bi bi-list"></i></button>
      <form class="adm__search" action="{{ route('admin.search') }}" role="search"><i class="bi bi-search"></i><label class="sr-only" for="admSearch">Search people, projects, bids and contracts</label><input id="admSearch" name="q" type="search" placeholder="Search people, projects, bids, contracts" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}"></form>
      <button class="flh__icon adm__theme" type="button" id="admTheme" aria-label="Dark mode" aria-pressed="{{ request()->cookie('admin_theme') === 'dark' ? 'true' : 'false' }}" title="Light or dark"><i class="bi bi-moon"></i><i class="bi bi-sun"></i></button>
      @php $unreadNotices = $me->unreadNotifications()->count(); @endphp
      <a class="flh__icon" href="{{ route('admin.notifications') }}" aria-label="Notifications{{ $unreadNotices ? " ({$unreadNotices} new)" : '' }}"><i class="bi bi-bell"></i>@if ($unreadNotices)<span class="fl-dot"></span>@endif</a>
      <div class="fl-menu-wrap">
        <button class="adm__me" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="admMenu" data-dd><span class="initials">{{ \App\Models\User::initialsOf($me->name) }}</span><span class="adm__who"><strong>{{ $me->name }}</strong><small>{{ $me->role_label }}</small></span><i class="bi bi-chevron-down"></i></button>
        <div class="fl-menu" id="admMenu" hidden>
          <a href="{{ route('admin.account') }}"><i class="bi bi-person-gear"></i>My account</a><hr>
          <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit" data-logout><i class="bi bi-box-arrow-right"></i>Log out</button></form>
        </div>
      </div>
    </header>
    <main class="adm__page">
      @hasSection('head')@yield('head')@else<div class="dash__head"><div>@hasSection('crumb')<a class="adm__back" href="@yield('crumb-url')"><i class="bi bi-arrow-left"></i>@yield('crumb')</a>@endif<h1>@yield('title')</h1><p>@yield('subtitle')</p></div><div class="row">@yield('actions')</div></div>@endif
      @if (session('status'))<div class="adm-alert adm-alert--ok" role="status"><i class="bi bi-check-circle-fill"></i>{{ session('status') }}</div>@endif
      @if (session('error'))<div class="adm-alert adm-alert--bad" role="alert"><i class="bi bi-exclamation-triangle-fill"></i>{{ session('error') }}</div>@endif
      @yield('content')
    </main>
  </div>
</div>
@if ($errors->any() && old('_modal'))
  @php $reopen = ['modal' => old('_modal'), 'values' => session()->getOldInput()]; @endphp
  <script type="application/json" id="reopen">@json($reopen)</script>
@endif
@endsection
