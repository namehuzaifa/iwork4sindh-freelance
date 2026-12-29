@extends('layouts.auth')
@section('title', 'Sign up')
@section('card-class', 'fl-auth__card--wide')
@section('content')
  <div class="fl-auth__steps" aria-hidden="true"><span class="is-on"></span><span @class(['is-on' => $step > 1])></span><span></span></div>
  <form method="post" action="{{ route('signup.store') }}" id="signupForm" data-once data-keep>
    @csrf
    @if ($google)<input type="hidden" name="google" value="1">@endif
    <div data-s="1" @if ($step !== 1) hidden @endif>
      <h1>Join as a client or freelancer</h1>
      <p class="fl-auth__sub">These are separate accounts. You can create the other one later with a different email.</p>
      @if ($google)<x-note icon="bi-google">Continuing as <strong>{{ $google['email'] }}</strong>. Choose your account type to finish.</x-note>@endif
      <div class="fl-join" role="radiogroup" aria-label="Account type">
        <label><input type="radio" name="role" value="client" @checked($role === 'client')><span class="fl-join__box"><i class="bi bi-building"></i><strong>I’m a client,<br>hiring for a project</strong><span>Post projects, review proposals and hire freelancers.</span></span></label>
        <label><input type="radio" name="role" value="freelancer" @checked($role === 'freelancer')><span class="fl-join__box"><i class="bi bi-person-workspace"></i><strong>I’m a freelancer,<br>looking for work</strong><span>Build a profile, send proposals and work with clients worldwide.</span></span></label>
      </div>
      <button class="btn btn-primary btn-lg btn-block mt-8" type="button" data-go="2">{{ $google ? 'Continue' : 'Create account' }}</button>
      <p class="fl-alt">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </div>

    <div data-s="2" @if ($step !== 2) hidden @endif>
      <h1 id="s2Title">Sign up to find work you love</h1>
      <p class="fl-auth__sub">{{ $google ? 'Just a few more details to finish your account.' : 'We’ll email you a code to confirm your address.' }}</p>
      <div class="form-grid">
        <div class="field"><label class="label" for="fn">First name <span class="req">*</span></label><input class="input" id="fn" name="first_name" value="{{ old('first_name', $google['first'] ?? '') }}" autocomplete="given-name" maxlength="80" required><x-error for="first_name" /></div>
        <div class="field"><label class="label" for="ln">Last name <span class="req">*</span></label><input class="input" id="ln" name="last_name" value="{{ old('last_name', $google['last'] ?? '') }}" autocomplete="family-name" maxlength="80" required><x-error for="last_name" /></div>
        <div class="field span-2" id="coField" hidden><label class="label" for="co">Company name <span class="help">(leave empty if you are hiring as an individual)</span></label><input class="input" id="co" name="company" value="{{ old('company') }}" autocomplete="organization" maxlength="120"><x-error for="company" /></div>
        <div class="field span-2"><label class="label" for="em">Email <span class="req">*</span></label>
          @if ($google)
            <input class="input" id="em" type="email" value="{{ $google['email'] }}" readonly>
            <span class="help"><i class="bi bi-patch-check-fill text-green"></i> Confirmed by Google</span>
          @else
            <input class="input" id="em" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
          @endif
          <x-error for="email" /></div>
        <x-location id="suCountry" :country="old('country_code', 'PK')" :city="old('city')" />
        <div class="field span-2"><label class="label" for="ph">Mobile number <span class="req">*</span></label><div class="phone-code-group"><x-phone-code :selected="old('phone_country', 'PK')" for="suCountry" /><input class="input" id="ph" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel-national" placeholder="300 1234567" maxlength="25" required></div><span class="help">Private: clients and freelancers never see it. You can also log in with it.</span><x-error for="phone" /><x-error for="phone_country" /></div>
        @unless ($google)
          <div class="field"><label class="label" for="pw1">Password <span class="req">*</span></label><x-password id="pw1" autocomplete="new-password" minlength="8" /><span class="help">At least 8 characters, with letters and numbers.</span><x-error for="password" /></div>
          <div class="field"><label class="label" for="pw2">Confirm password <span class="req">*</span></label><x-password id="pw2" name="password_confirmation" autocomplete="new-password" minlength="8" /></div>
        @endunless
      </div>
      <label class="check mt-4"><input type="checkbox" name="marketing" value="1" @checked(old('marketing'))> Send me tips and project recommendations by email</label>
      <label class="check"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))> <span>I agree to the {{ site('name') }} <a href="{{ route('terms') }}" target="_blank">Terms</a> and <a href="{{ route('privacy') }}" target="_blank">Privacy Policy</a></span></label>
      <x-error for="terms" />
      <div class="form-actions" style="justify-content:space-between"><button class="btn btn-ghost" type="button" data-go="1"><i class="bi bi-arrow-left"></i>Back</button><button class="btn btn-primary btn-lg" type="submit">Create my account</button></div>
    </div>
  </form>
  @unless ($google)<x-google-button />@endunless
@endsection
@push('scripts')
<script nonce="{{ csp_nonce() }}">
  (function () {
    const form = document.getElementById('signupForm');
    const role = () => form.querySelector('[name=role]:checked').value;
    const describe = () => {
      document.getElementById('s2Title').textContent = role() === 'client' ? 'Sign up to hire talent' : 'Sign up to find work you love';
      document.getElementById('coField').hidden = role() !== 'client';
    };
    form.addEventListener('click', e => {
      const go = e.target.closest('[data-go]');
      if (!go) return;
      describe();
      form.querySelectorAll('[data-s]').forEach(x => { x.hidden = x.dataset.s !== go.dataset.go; });
      document.querySelectorAll('.fl-auth__steps span').forEach((x, i) => x.classList.toggle('is-on', i < Number(go.dataset.go)));
      window.scrollTo(0, 0);
    });
    // Enter in the first step must not submit a half-filled form.
    form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.name === 'role') { e.preventDefault(); form.querySelector('[data-go="2"]').click(); } });
    describe();
  })();
</script>
@endpush
