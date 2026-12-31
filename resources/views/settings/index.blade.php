@extends('layouts.app')
@section('title', 'Settings')
@use('App\Http\Controllers\SettingsController')
@use('App\Models\User')
@use('App\Support\Phone')
@php
  if ($errors->password->any() || $errors->twoStep->any()) { $tab = 'security'; }
  if ($errors->email->any() || $errors->emailCode->any() || $errors->default->any()) { $tab = 'account'; }
  $hasPassword = (bool) $user->password;
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <div class="fl-page-head"><div><h1>Settings</h1><p>Your account, emails and security.</p></div></div>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle-fill" warn>{{ session('error') }}</x-note>@endif

    <div class="fl-layout" data-tabset>
      <nav class="card dash__nav" aria-label="Settings">
        @foreach (SettingsController::TABS as $key => [$label, $icon])
          <a href="{{ route('settings', ['tab' => $key]) }}" data-tab="{{ $key }}" class="{{ $tab === $key ? 'is-active' : '' }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"><i class="bi {{ $icon }}"></i>{{ $label }}</a>
        @endforeach
      </nav>

      <div>
        {{-- Account --}}
        <div data-panel="account" @if ($tab !== 'account') hidden @endif>
          <form class="card form-section" method="POST" action="{{ route('settings.account') }}" novalidate>@csrf @method('PUT')
            <div class="form-section__head"><span class="icon-box"><i class="bi bi-person"></i></span><div><h2>Account</h2><p>Your name, location and mobile number. Your mobile number is never shown on your profile.</p></div></div>
            @if ($errors->default->any())<p class="help text-danger" role="alert"><i class="bi bi-exclamation-circle"></i> Please check the highlighted fields below.</p>@endif
            <div class="form-grid">
              <div class="field"><label class="label" for="stFirst">First name <span class="req">*</span></label><input class="input" id="stFirst" name="first_name" value="{{ old('first_name', $user->first_name) }}" maxlength="80" autocomplete="given-name" required @readonly($nameLocked)><x-error for="first_name" /></div>
              <div class="field"><label class="label" for="stLast">Last name <span class="req">*</span></label><input class="input" id="stLast" name="last_name" value="{{ old('last_name', $user->last_name) }}" maxlength="80" autocomplete="family-name" required @readonly($nameLocked)><x-error for="last_name" /></div>
              @if ($nameLocked)<p class="help span-2 mb-0"><i class="bi bi-lock"></i> {{ $user->identity_verified_at ? 'Your name was checked with your identity document, so it cannot be changed here.' : 'Your name cannot be changed while we check your identity document.' }} <a href="{{ route('contact') }}">Contact us</a> if it is wrong.</p>@endif
              <x-location id="stCountry" :country="old('country_code', $user->country_code)" :city="old('city', $user->city)" />
              <div class="field span-2"><label class="label" for="stPhone">Mobile number <span class="req">*</span></label>
                <div class="phone-code-group"><x-phone-code :selected="old('phone_country', $user->phone_country ?: 'PK')" for="stCountry" /><input class="input" id="stPhone" name="phone" type="tel" value="{{ old('phone', Phone::national($user->phone, $user->phone_country)) }}" autocomplete="tel-national" placeholder="300 1234567" maxlength="25" required></div>
                <x-error for="phone" /><x-error for="phone_country" /></div>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save changes</button></div>
          </form>

          <div class="card form-section">
            <div class="form-section__head"><span class="icon-box"><i class="bi bi-envelope"></i></span><div><h2>Email</h2><p>We send codes and updates here. It is never shown on your profile.</p></div></div>
            <div class="fl-setting"><div><strong>{{ $user->email }}</strong><span>Your current email</span></div><span class="fl-status fl-status--open">Verified</span></div>
            @if ($pendingEmail)
              <form class="form-stack mt-4" method="POST" action="{{ route('settings.email.confirm') }}" style="max-width:460px" novalidate>@csrf
                <p class="help">We sent a 6-digit code to <strong>{{ $pendingEmail }}</strong>. Your email changes when you enter it.</p>
                <div class="field"><label class="label" for="stCode">Code</label><input class="input" id="stCode" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus><x-error for="code" bag="emailCode" /></div>
                <div class="form-actions"><button class="btn btn-primary" type="submit">Change email</button>
                  <button class="btn btn-ghost" type="submit" form="cancelEmail">Cancel</button></div>
              </form>
              <form id="cancelEmail" method="POST" action="{{ route('settings.email.cancel') }}" hidden>@csrf @method('DELETE')</form>
            @else
              <details class="fl-details mt-4" @if ($errors->email->any()) open @endif>
                <summary>Change email <i class="bi bi-chevron-down"></i></summary>
                <form class="form-stack mt-4" method="POST" action="{{ route('settings.email') }}" style="max-width:460px" novalidate>@csrf
                  <div class="field"><label class="label" for="stEmail">New email</label><input class="input" id="stEmail" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required><x-error for="email" bag="email" /></div>
                  @if ($hasPassword)
                    <div class="field"><label class="label" for="stEmailPw">Your password</label><x-password id="stEmailPw" name="current_password" /><x-error for="current_password" bag="email" /></div>
                  @endif
                  <p class="help">We will send a code to the new email to check it is yours.</p>
                  <div class="form-actions"><button class="btn btn-primary" type="submit">Send code</button></div>
                </form>
              </details>
            @endif
          </div>
        </div>

        {{-- Notifications --}}
        <div class="card form-section" data-panel="notifications" @if ($tab !== 'notifications') hidden @endif>
          <div class="form-section__head"><span class="icon-box"><i class="bi bi-bell"></i></span><div><h2>Notifications</h2><p>Choose what we email you about. Everything still appears under <a href="{{ route('notifications') }}">Notifications</a> on the site.</p></div></div>
          @foreach (User::EMAIL_GROUPS as $group => [$label, $text])
            <div class="fl-setting"><div><strong>{{ $label }}</strong><span>{{ $text }}</span></div>
              <label class="fl-switch"><input type="checkbox" data-pref="{{ $group }}" @checked($user->wantsEmail($group)) aria-label="Email me about {{ Str::lower($label) }}"><span></span></label></div>
          @endforeach
          <div class="fl-setting"><div><strong>Account and security</strong><span>Login codes, email changes and notices about your account. These are always sent.</span></div><span class="fl-status fl-status--open">Always on</span></div>
        </div>

        {{-- Password & security --}}
        <div data-panel="security" @if ($tab !== 'security') hidden @endif>
          <form class="card form-section" method="POST" action="{{ route('settings.password') }}" novalidate>@csrf @method('PUT')
            <div class="form-section__head"><span class="icon-box"><i class="bi bi-lock"></i></span><div><h2>{{ $hasPassword ? 'Change password' : 'Set a password' }}</h2><p>{{ $hasPassword ? 'Other browsers where you are logged in will be logged out.' : 'You log in with Google. Set a password to also log in with your email.' }}</p></div></div>
            <div class="form-stack" style="max-width:460px">
              @if ($hasPassword)
                <div class="field"><label class="label" for="pwCurrent">Current password</label><x-password id="pwCurrent" name="current_password" /><x-error for="current_password" bag="password" /></div>
              @endif
              <div class="field"><label class="label" for="pwNew">New password</label><x-password id="pwNew" autocomplete="new-password" /><span class="help">At least 8 characters, with letters and numbers.</span><x-error for="password" bag="password" /></div>
              <div class="field"><label class="label" for="pwRepeat">Repeat new password</label><x-password id="pwRepeat" name="password_confirmation" autocomplete="new-password" /></div>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">{{ $hasPassword ? 'Change password' : 'Set password' }}</button></div>
          </form>

          <form class="card form-section" method="POST" action="{{ route('settings.two-step') }}" novalidate>@csrf @method('PUT')
            <input type="hidden" name="enable" value="{{ $user->two_factor ? 0 : 1 }}">
            <div class="form-section__head"><span class="icon-box icon-box--green"><i class="bi bi-shield-lock"></i></span><div><h2>Two-step verification</h2><p>When you log in with your password, we also email you a 6-digit code.</p></div></div>
            <div class="fl-setting"><div><strong>Two-step verification</strong><span>{{ $user->two_factor ? 'On: a code is needed at every password login' : 'Off' }}</span></div>
              <span class="fl-status fl-status--{{ $user->two_factor ? 'open' : 'draft' }}">{{ $user->two_factor ? 'On' : 'Off' }}</span></div>
            @if ($hasPassword)
              <div class="form-stack mt-4" style="max-width:460px">
                <div class="field"><label class="label" for="tsPw">Your password</label><x-password id="tsPw" name="current_password" /><x-error for="current_password" bag="twoStep" /></div>
              </div>
              <div class="form-actions"><button class="btn {{ $user->two_factor ? 'btn-outline' : 'btn-primary' }}" type="submit">{{ $user->two_factor ? 'Turn off' : 'Turn on' }}</button></div>
            @else
              <p class="help mt-4">Set a password first. Logging in with Google is protected by your Google account.</p>
            @endif
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script nonce="{{ csp_nonce() }}">
  document.querySelectorAll('[data-pref]').forEach((box) => box.addEventListener('change', async () => {
    box.disabled = true;
    try {
      const json = await FL.request('PUT', @json(route('settings.emails')), { group: box.dataset.pref, on: box.checked ? 1 : 0 });
      FL.toast(json.message);
    } catch (error) {
      box.checked = !box.checked;
      FL.toast(error.message, 'error');
    } finally {
      box.disabled = false;
    }
  }));
</script>
@endpush
