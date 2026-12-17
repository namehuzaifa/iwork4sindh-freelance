@extends('layouts.auth')
@section('title', 'Choose a new password')
@push('meta')<meta name="robots" content="noindex"><meta name="referrer" content="no-referrer">@endpush
@section('content')
  <h1>Choose a new password</h1>
  <p class="fl-auth__sub">At least 8 characters, with letters and numbers.</p>
  <form class="form-stack" method="post" action="{{ route('password.update') }}" data-once>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="field"><label class="label" for="email">Email</label><input class="input" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required><x-error for="email" /></div>
    <div class="field"><label class="label" for="pw1">New password <span class="req">*</span></label><x-password id="pw1" autocomplete="new-password" minlength="8" /><x-error for="password" /></div>
    <div class="field"><label class="label" for="pw2">Confirm new password <span class="req">*</span></label><x-password id="pw2" name="password_confirmation" autocomplete="new-password" minlength="8" /></div>
    <button class="btn btn-primary btn-lg btn-block" type="submit">Change password</button>
  </form>
  <p class="fl-alt"><a href="{{ route('password.request') }}">Request a new link</a></p>
@endsection
