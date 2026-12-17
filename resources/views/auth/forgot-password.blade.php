@extends('layouts.auth')
@section('title', 'Forgot password')
@section('content')
  <div class="text-center"><span class="icon-box enroll-icon"><i class="bi bi-key"></i></span></div>
  <h1>Forgot your password?</h1>
  <p class="fl-auth__sub">Enter your email and we’ll send you a link to choose a new one.</p>
  @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
  <form class="form-stack" method="post" action="{{ route('password.email') }}" data-once>
    @csrf
    <div class="field"><label class="label" for="email">Email <span class="req">*</span></label><input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus><x-error for="email" /></div>
    <button class="btn btn-primary btn-lg btn-block" type="submit">Send reset link</button>
  </form>
  <p class="fl-alt"><a href="{{ route('login') }}"><i class="bi bi-arrow-left"></i> Back to log in</a></p>
@endsection
