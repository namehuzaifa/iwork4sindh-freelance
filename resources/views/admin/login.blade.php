@extends('layouts.base')
@section('title', 'Admin login')
@push('meta')<meta name="robots" content="noindex, nofollow">@endpush
@push('styles')<link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">@endpush
@section('body')
<main class="adm-login">
  <div class="card adm-login__card">
    <img src="{{ app(\App\Support\Site::class)->image('logo') }}" alt="{{ site('name') }}" height="26">
    <h1>Admin panel</h1>
    <p class="text-muted">For {{ site('name') }} staff only.</p>
    <form class="form-stack" method="post" action="{{ route('admin.login.store') }}" data-once>
      @csrf
      <div class="field"><label class="label" for="email">Email</label><input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus @error('email') aria-invalid="true" aria-describedby="email-error" @enderror><x-error for="email" /></div>
      <div class="field"><label class="label" for="password">Password</label><x-password id="password" /><x-error for="password" /></div>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Log in</button>
    </form>
    <a class="link-arrow mt-6" href="{{ route('home') }}"><i class="bi bi-arrow-left"></i>Back to the website</a>
  </div>
</main>
@endsection
