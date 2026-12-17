@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<section class="fl-wrap">
  <div class="container">
    <div class="fl-page-head">
      <div>
        <h1>{{ $welcome ? 'Welcome to iWork4Sindh Freelancing! 🎉' : "Assalam o Alaikum, {$user->display_name} 👋" }}</h1>
        <p>{{ $welcome ? 'Post your first project and start receiving proposals from freelancers.' : 'Manage your projects, proposals and hires.' }}</p>
      </div>
      <div class="row"><a class="btn btn-outline" href="{{ $user->profile_url }}"><i class="bi bi-eye"></i>View profile</a><a class="btn btn-primary" href="{{ route('post-project') }}"><i class="bi bi-plus-lg"></i>Post a project</a></div>
    </div>
    @if ($welcome)
      <div class="fl-start"><h2>Get started</h2><p>Three steps to your first hire.</p><div class="fl-start__steps">
        <div class="fl-start__step is-done"><div class="row"><span class="fl-start__n"><i class="bi bi-check-lg"></i></span><strong>Set up your profile</strong></div><p>Business details added.</p><a class="link-arrow" href="{{ route('client.profile.edit') }}">Edit <i class="bi bi-arrow-right"></i></a></div>
        <div class="fl-start__step"><div class="row"><span class="fl-start__n">2</span><strong>Post a project</strong></div><p>Describe the work and set a budget in PKR, USD or EUR.</p><a class="btn btn-primary btn-sm" href="{{ route('post-project') }}">Post a project</a></div>
        <div class="fl-start__step"><div class="row"><span class="fl-start__n">3</span><strong>Choose a freelancer</strong></div><p>Compare proposals and send an offer.</p><a class="btn btn-outline btn-sm" href="{{ route('find-talent') }}">Find talent</a></div>
      </div></div>
    @endif
    <div class="fl-layout fl-layout--right">
      <div class="card card--flush">
        <div class="card__head"><h2>Your projects</h2></div>
        <x-empty icon="bi-megaphone" title="No projects yet" text="Post a project to start receiving proposals."><a class="btn btn-primary btn-sm" href="{{ route('post-project') }}">Post a project</a></x-empty>
      </div>
      <aside class="fl-side">
        <div class="card"><h2 class="card-title tag-title">Freelancers to look at</h2>
          <div class="stack">
            @forelse ($recommended as $profile)
              <a class="fl-mini" href="{{ $profile->user->profile_url }}"><x-avatar :user="$profile->user" /><div><strong>{{ $profile->user->full_name }}</strong><small>{{ $profile->title }} · {{ $profile->user->country_name }}</small></div></a>
            @empty
              <p class="text-muted mb-0">New freelancers will appear here.</p>
            @endforelse
          </div>
          <a class="link-arrow mt-4" href="{{ route('find-talent') }}">Search talent <i class="bi bi-arrow-right"></i></a>
        </div>
      </aside>
    </div>
  </div>
</section>
@endsection
