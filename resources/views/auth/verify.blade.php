@extends('layouts.auth')
{{-- The code page of sign-up, and of logging in with two-step verification ($login) --}}
@php $login ??= false; @endphp
@section('title', $login ? 'Enter your log-in code' : 'Verify your email')
@section('content')
  @unless ($login)<div class="fl-auth__steps" aria-hidden="true"><span class="is-on"></span><span class="is-on"></span><span class="is-on"></span></div>@endunless
  <div class="text-center"><span class="icon-box enroll-icon"><i class="bi {{ $login ? 'bi-shield-lock' : 'bi-envelope-check' }}"></i></span></div>
  <h1>{{ $login ? 'Two-step verification' : 'Verify your email' }}</h1>
  <p class="fl-auth__sub">Enter the 6-digit code we sent to <strong>{{ $user->email }}</strong></p>
  @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
  @if (session('otp_error'))<x-note icon="bi-exclamation-circle" warn>{{ session('otp_error') }}</x-note>@endif
  <form method="post" action="{{ route($login ? 'login.code.store' : 'verify.store') }}" id="otpForm" data-once>
    @csrf
    <label class="sr-only" for="code">6-digit code</label>
    <input class="input fl-otp-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus>
    <div class="text-center"><x-error for="code" /></div>
    <button class="btn btn-primary btn-lg btn-block mt-6" type="submit">{{ $login ? 'Log in' : 'Verify & continue' }}</button>
  </form>
  <form class="fl-alt" method="post" action="{{ route($login ? 'login.code.resend' : 'verify.resend') }}" data-once>@csrf Didn’t get it? Check your spam folder or <button class="btn btn-ghost btn-sm" type="submit" id="resend" data-wait="{{ $wait }}">Resend code</button></form>
  @if ($login)
    <p class="fl-alt">No access to this email? <a href="{{ route('contact') }}">Contact support</a> · <a href="{{ route('login') }}">Back to log in</a></p>
  @else
    <p class="fl-alt">Wrong email? <a href="{{ route('signup') }}">Start again</a></p>
  @endif
@endsection
@push('scripts')
<script nonce="{{ csp_nonce() }}">
  (function () {
    const input = document.getElementById('code'), resend = document.getElementById('resend');
    input.addEventListener('input', () => {
      input.value = input.value.replace(/\D/g, '').slice(0, 6);
      if (input.value.length === 6) document.getElementById('otpForm').requestSubmit();
    });
    let wait = Number(resend.dataset.wait);
    const tick = () => {
      resend.disabled = wait > 0;
      resend.textContent = wait > 0 ? `Resend in ${wait}s` : 'Resend code';
      if (wait-- > 0) setTimeout(tick, 1000);
    };
    tick();
  })();
</script>
@endpush
