@extends('layouts.base')
@section('title', 'Enter your code')
@push('meta')<meta name="robots" content="noindex, nofollow">@endpush
@push('styles')<link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">@endpush
@section('body')
<main class="adm-login">
  <div class="card adm-login__card">
    <img src="{{ app(\App\Support\Site::class)->image('logo') }}" alt="{{ site('name') }}" height="26">
    <h1>Enter your code</h1>
    <p class="text-muted break-anywhere">We sent a 6-digit code to <b>{{ $email }}</b>.</p>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif
    <form class="form-stack" method="post" action="{{ route('admin.login.code.store') }}" data-once>
      @csrf
      <div class="field"><label class="label" for="code">Code</label><input class="input fl-otp-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus @error('code') aria-invalid="true" aria-describedby="code-error" @enderror><x-error for="code" /></div>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Log in</button>
    </form>
    <form class="mt-6" method="post" action="{{ route('admin.login.code.resend') }}" data-once>@csrf <span class="text-muted">Didn’t get it? Check your spam folder or</span> <button class="btn btn-ghost btn-sm" type="submit">Send a new code</button></form>
    <a class="link-arrow mt-4" href="{{ route('admin.login') }}"><i class="bi bi-arrow-left"></i>Back to log in</a>
  </div>
</main>
@endsection
