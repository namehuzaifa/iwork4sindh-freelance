@extends('layouts.auth')
@section('title', 'Log in')
@section('content')
  <h1>Log in</h1>
  <p class="fl-auth__sub">{{ session()->has('url.intended') ? 'Please log in to continue.' : 'Welcome back to '.site('full_name').'.' }}</p>
  @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
  <form class="form-stack" method="post" action="{{ route('login.store') }}" data-once>
    @csrf
    <div class="field"><label class="label" for="lid">Email or phone <span class="req">*</span></label>
      <div class="phone-code-group" id="loginGroup"><x-phone-code :selected="old('phone_country', 'PK')" id="loginCode" /><input class="input" id="lid" name="login" value="{{ old('login') }}" autocomplete="username" placeholder="Email or phone number" maxlength="255" required @error('login') aria-invalid="true" aria-describedby="login-error" @enderror></div>
      <x-error for="login" /></div>
    <div class="field"><label class="label" for="lpw">Password <span class="req">*</span></label><x-password id="lpw" /><x-error for="password" /></div>
    <div class="form-row"><label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me logged in</label><a href="{{ route('password.request') }}">Forgot password?</a></div>
    <button class="btn btn-primary btn-lg btn-block" type="submit">Log in</button>
  </form>
  <x-google-button />
  <p class="fl-alt">Don’t have an account? <a href="{{ route('signup') }}">Sign up</a></p>
@endsection
@push('scripts')
<script nonce="{{ csp_nonce() }}">
  // The country code only matters for a phone number, so it is hidden while an email is being typed.
  (function () {
    const input = document.getElementById('lid'), code = document.getElementById('loginCode');
    const sync = () => {
      const isPhone = /^[+\d][\d\s()-]*$/.test(input.value.trim());
      code.hidden = !isPhone;
      document.getElementById('loginGroup').classList.toggle('phone-code-group', isPhone);
    };
    input.addEventListener('input', sync); sync();
  })();
</script>
@endpush
