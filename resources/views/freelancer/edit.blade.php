@extends('layouts.app')
@section('title', 'Edit profile')
@php
  // [id, heading, icon, button label, profile-strength task]
  $sections = [
      ['video', 'Introduction video', 'bi-camera-video', 'Edit', null],
      ['overview', 'Overview', 'bi-card-text', 'Edit', 'overview'],
      ['skills', 'Skills', 'bi-stars', 'Edit', 'skills'],
      ['portfolio', 'Portfolio', 'bi-images', 'Add', 'portfolio'],
      ['employment', 'Employment history', 'bi-briefcase', 'Add', 'employment'],
      ['education', 'Education', 'bi-mortarboard', 'Add', 'education'],
      ['certs', 'Certifications', 'bi-award', 'Add', 'certs'],
      ['languages', 'Languages', 'bi-translate', 'Add', null],
      ['links', 'Linked accounts', 'bi-link-45deg', 'Edit', null],
  ];
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <div class="fl-page-head"><div><h1>Edit profile</h1><p>Keep your profile complete — it’s how clients find and trust you.</p></div><div class="row"><a class="btn btn-outline btn-sm" href="{{ route('my-services') }}"><i class="bi bi-box-seam"></i>Your services</a><a class="btn btn-outline btn-sm" href="{{ $user->profile_url }}"><i class="bi bi-eye"></i>View public profile</a></div></div>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    <div class="fl-layout fl-layout--right">
      <div class="stack">
        <div class="card fl-edit" id="sec-intro">
          <div class="fl-profile-head">
            <div class="fl-profile-head__ava"><span class="fl-avatar fl-avatar--ini fl-avatar--xl" id="editAvatar"></span><label class="fl-edit__btn fl-photo-btn" title="Change photo"><i class="bi bi-camera"></i><span class="sr-only">Change photo</span><input type="file" class="sr-only" id="photoInput" accept="image/*"></label></div>
            <div class="fl-profile-head__info"><h1>{{ $user->full_name }}</h1>
              <p class="fl-profile-head__title"><span id="vTitle"></span><span class="fl-rate-tag" id="vRate"></span></p>
              <ul class="fl-meta"><li><i class="bi bi-geo-alt"></i><span id="vLocation"></span></li><li><i class="bi bi-clock"></i><span id="vAvailability"></span></li><li><i class="bi bi-bar-chart"></i><span id="vLevel"></span></li></ul>
              <p class="fl-schedule" id="vSchedule" hidden></p></div>
            <button class="fl-edit__btn" type="button" data-edit="intro" aria-label="Edit title, rate and location"><i class="bi bi-pencil"></i></button>
          </div>
          <button class="btn btn-ghost btn-sm mt-4" type="button" id="removePhoto" hidden><i class="bi bi-trash3"></i>Remove photo</button>
        </div>
        @foreach ($sections as [$id, $heading, $icon, $verb, $task])
          <div class="card fl-edit" id="sec-{{ $id }}">
            <div class="fl-edit__head"><h2><i class="bi {{ $icon }} text-primary"></i>{{ $heading }} @if ($task)<span class="fl-pts" data-points="{{ $task }}" hidden></span>@endif</h2><button class="fl-edit__btn" type="button" data-edit="{{ $id }}" aria-label="{{ $verb }} {{ strtolower($heading) }}"><i class="bi {{ $verb === 'Add' ? 'bi-plus-lg' : 'bi-pencil' }}"></i></button></div>
            <div data-view="{{ $id }}"></div>
          </div>
        @endforeach
      </div>
      <aside class="fl-side">
        <div class="card fl-edit" id="sec-settings">
          <div class="fl-edit__head"><h2><i class="bi bi-eye text-primary"></i>Profile settings</h2><button class="fl-edit__btn" type="button" data-edit="settings" aria-label="Edit profile settings"><i class="bi bi-pencil"></i></button></div>
          <div data-view="settings"></div>
        </div>
        <div class="card">
          <div class="fl-complete"><div class="fl-ring" id="ring"><span id="percent"></span></div><div><strong>Profile strength</strong><p class="help mb-0" id="levelText"></p></div></div>
          <ul class="fl-strength mt-4" id="checklist"></ul>
          <div class="fl-level"><i class="bi bi-trophy"></i><div id="nextLevel"></div></div>
        </div>
      </aside>
    </div>
  </div>
</section>
<div class="modal" id="editModal" hidden role="dialog" aria-modal="true" aria-labelledby="editTitle">
  <div class="modal__box"><button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <h2 id="editTitle"></h2>
    <form class="form-stack" id="editForm" novalidate onsubmit="return false">
      <div id="editBody" class="form-stack"></div>
      <p class="help text-danger mb-0" id="editError" role="alert"></p>
      <div class="form-actions"><button class="btn btn-ghost" type="button" data-modal-close>Cancel</button><button class="btn btn-primary" type="submit">Save</button></div>
    </form>
  </div>
</div>
@endsection
@include('freelancer._script', ['page' => [
  'profile' => $profile,
  'accounts' => config('marketplace.linked_accounts'),
  'visibility' => config('marketplace.visibility'),
  'preferences' => config('marketplace.project_preferences'),
  'urls' => [
      'video' => route('freelancer.profile.video'),
      'links' => route('freelancer.profile.links'),
      'settings' => route('freelancer.profile.settings'),
      'portfolio' => url('/profile/portfolio'),
      'intro' => route('freelancer.profile.intro'),
      'overview' => route('freelancer.profile.overview'),
      'skills' => route('freelancer.profile.skills'),
      'photo' => route('freelancer.profile.photo'),
      'items' => url('/profile/items'),
  ],
]])
