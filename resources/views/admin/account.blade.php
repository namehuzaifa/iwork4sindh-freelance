@extends('layouts.admin')
@section('title', 'My account')
@section('subtitle', $admin->email.' · '.$admin->role_label)
@section('content')
<form class="card form-stack" method="post" action="{{ route('admin.account.update') }}" style="max-width:560px" data-once>
  @csrf @method('PUT')
  <div class="field"><label class="label" for="name">Name</label><input class="input" id="name" name="name" value="{{ old('name', $admin->name) }}" maxlength="120" required><x-error for="name" /></div>
  <p class="text-muted mb-0">To change your password, fill in all three fields below. Leave them empty to keep it.</p>
  <div class="field"><label class="label" for="current">Current password</label><x-password id="current" name="current_password" :required="false" /><x-error for="current_password" /></div>
  <div class="field"><label class="label" for="new">New password</label><x-password id="new" autocomplete="new-password" :required="false" /><span class="help">At least 10 characters, with letters and numbers.</span><x-error for="password" /></div>
  <div class="field"><label class="label" for="repeat">Repeat new password</label><x-password id="repeat" name="password_confirmation" autocomplete="new-password" :required="false" /></div>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Save</button></div>
</form>

@php $entering = ! $admin->two_factor && session('admin_two_step'); @endphp
<section class="card form-stack mt-6" style="max-width:560px" id="two-step">
  <div class="row-between"><h2 class="card-title mb-0">Two-step verification</h2><span class="fl-status fl-status--{{ $admin->two_factor ? 'open' : 'draft' }}">{{ $admin->two_factor ? 'On' : 'Off' }}</span></div>
  <p class="text-muted mb-0">{{ $admin->two_factor ? 'After your password we also ask for a code that we email to '.$admin->email.'.' : 'Recommended. After your password we also ask for a code that we email to '.$admin->email.', so someone who knows your password still cannot get in.' }}</p>
  @if ($entering)
    <form class="form-stack" method="post" action="{{ route('admin.account.two-step.confirm') }}" data-once>
      @csrf
      <div class="field"><label class="label" for="twoCode">6-digit code from the email</label><input class="input" id="twoCode" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required>@error('code', 'twoStep')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror</div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Turn it on</button></div>
    </form>
  @endif
  <form class="form-stack" method="post" action="{{ route('admin.account.two-step') }}" data-once>
    @csrf
    <div class="field"><label class="label" for="twoPassword">{{ $entering ? 'No email? Enter your password for a new code' : 'Your password' }}</label><x-password id="twoPassword" />@error('password', 'twoStep')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror</div>
    <div class="form-actions"><button class="btn {{ $admin->two_factor || $entering ? 'btn-outline' : 'btn-primary' }}" type="submit">{{ $admin->two_factor ? 'Turn it off' : ($entering ? 'Send a new code' : 'Email me a code') }}</button></div>
  </form>
</section>
@endsection
