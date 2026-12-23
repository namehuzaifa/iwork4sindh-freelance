@extends('layouts.base')
@push('meta')<meta name="robots" content="noindex, nofollow">@endpush
@push('styles')<link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">@endpush
@push('scripts')<script src="{{ asset_v('js/admin.js') }}"></script>@endpush
@php
  $me = auth('admin')->user();
  // [label, route, active pattern, icon, count, super admins only]
  $menu = [
      ['Dashboard', 'admin.dashboard', 'admin.dashboard', 'bi-grid-1x2', 0, false],
      ['Users', 'admin.users.index', 'admin.users.*', 'bi-people', 0, false],
      ['Projects', 'admin.projects.index', 'admin.projects.*', 'bi-megaphone', 0, false],
      ['Services', 'admin.services.index', 'admin.services.*', 'bi-box-seam', 0, false],
      ['Contracts', 'admin.contracts.index', 'admin.contracts.*', 'bi-kanban', 0, false],
      ['Reports', 'admin.reports.index', 'admin.reports.*', 'bi-shield-exclamation', \App\Models\ContractReport::where('status', 'new')->count(), false],
      ['Reviews', 'admin.reviews.index', 'admin.reviews.*', 'bi-star', 0, false],
      ['Categories', 'admin.categories.index', 'admin.categories.*', 'bi-tags', 0, false],
      ['Skills', 'admin.skills.index', 'admin.skills.*', 'bi-stars', \App\Models\Skill::where('is_approved', false)->count(), false],
      ['Messages', 'admin.messages.index', 'admin.messages.*', 'bi-envelope', \App\Models\ContactMessage::where('status', 'new')->count(), false],
      ['Admins', 'admin.admins.index', 'admin.admins.*', 'bi-shield-lock', 0, true],
      ['Activity log', 'admin.activity', 'admin.activity', 'bi-clock-history', 0, true],
  ];
@endphp
@section('body')
<div class="adm">
  <aside class="adm__side" id="admSide">
    <a class="adm__brand" href="{{ route('admin.dashboard') }}"><img src="{{ asset_v('images/logo-wordmark.png') }}" alt="iWork4Sindh"><span>Admin</span></a>
    <nav aria-label="Admin">
      @foreach ($menu as [$label, $route, $pattern, $icon, $count, $super])
        @continue($super && ! $me->isSuper())
        <a href="{{ route($route) }}" @class(['is-active' => request()->routeIs($pattern)]) @if (request()->routeIs($pattern)) aria-current="page" @endif><i class="bi {{ $icon }}"></i>{{ $label }}@if ($count)<b aria-label="{{ $count }} waiting">{{ $count }}</b>@endif</a>
      @endforeach
    </nav>
    <a class="adm__site" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i>Open website</a>
  </aside>
  <div class="adm__scrim" id="admScrim" hidden></div>
  <div class="adm__main">
    <header class="adm__top">
      <button class="btn btn-ghost btn-icon adm__burger" type="button" id="admBurger" aria-label="Open menu" aria-expanded="false" aria-controls="admSide"><i class="bi bi-list"></i></button>
      <form class="adm__search" action="{{ route('admin.users.index') }}" role="search"><i class="bi bi-search"></i><label class="sr-only" for="admSearch">Search users</label><input id="admSearch" name="q" type="search" placeholder="Find a user by name, email or phone" value="{{ request()->routeIs('admin.users.index') ? request('q') : '' }}"></form>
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
      <div class="dash__head"><div>@hasSection('crumb')<a class="adm__back" href="@yield('crumb-url')"><i class="bi bi-arrow-left"></i>@yield('crumb')</a>@endif<h1>@yield('title')</h1><p>@yield('subtitle')</p></div><div class="row">@yield('actions')</div></div>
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
