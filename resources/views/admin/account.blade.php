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
@endsection
