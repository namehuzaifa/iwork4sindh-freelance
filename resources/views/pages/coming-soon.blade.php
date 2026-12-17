@extends('layouts.app')
@section('title', $title)
@section('content')
<section class="fl-wrap"><div class="container">
  <div class="card soon">
    <span class="icon-box enroll-icon"><i class="bi bi-cone-striped"></i></span>
    <h1 style="font-size:var(--fs-2xl)">{{ $title }} is coming soon</h1>
    <p class="text-muted">We are still building this part of iWork4Sindh Freelancing. {{ auth()->check() ? 'Until then, complete your profile so you are ready when it opens.' : 'Create your account now so you are ready when it opens.' }}</p>
    <div class="row">
      @auth
        <a class="btn btn-primary" href="{{ route('dashboard') }}">Go to dashboard</a><a class="btn btn-outline" href="{{ auth()->user()->edit_profile_url }}">Edit my profile</a>
      @else
        <a class="btn btn-primary" href="{{ route('signup') }}">Sign up</a><a class="btn btn-outline" href="{{ route('home') }}">Back to home</a>
      @endauth
    </div>
  </div>
</div></section>
@endsection
