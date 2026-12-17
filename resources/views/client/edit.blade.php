@extends('layouts.app')
@section('title', 'Client profile')
@php $isFirstTime = ! $profile->completed_at; @endphp
@section('content')
<section class="fl-wrap">
  <div class="container narrow">
    @if ($isFirstTime)<x-note icon="bi-stars"><strong>Your account is ready!</strong> Tell freelancers about your business, so they know who they will work with.</x-note>@endif
    <div class="fl-page-head"><div><h1>Your client profile</h1><p>This is what freelancers see when they review your projects.</p></div>@unless ($isFirstTime)<a class="btn btn-outline btn-sm" href="{{ $user->profile_url }}"><i class="bi bi-eye"></i>Preview</a>@endunless</div>
    @if ($errors->any())<p class="help text-danger" role="alert"><i class="bi bi-exclamation-circle"></i> Please check the highlighted fields below.</p>@endif
    <form method="post" action="{{ route('client.profile.update') }}" enctype="multipart/form-data" data-once>
      @csrf @method('PUT')
      <div class="card form-section"><div class="form-section__head"><span class="icon-box"><i class="bi bi-person-badge"></i></span><div><h2>Hiring as</h2><p>A registered business or an individual.</p></div></div>
        <div class="fl-choice fl-choice--2">
          @foreach (['company' => ['bi-building', 'Company / organisation', 'Registered business, NGO or government body'], 'individual' => ['bi-person', 'Individual', 'Hiring for personal or small projects']] as $value => [$icon, $label, $hint])
            <label><input type="radio" name="account_type" value="{{ $value }}" @checked(old('account_type', $profile->account_type ?? 'company') === $value)><span class="fl-choice__box"><i class="bi {{ $icon }}"></i><strong>{{ $label }}</strong><span>{{ $hint }}</span></span></label>
          @endforeach
        </div><x-error for="account_type" />
      </div>
      <div class="card form-section"><div class="form-section__head"><span class="icon-box"><i class="bi bi-building"></i></span><div><h2>Business details</h2><p>Basic information about you or your organisation.</p></div></div>
        <div class="row mb-2" style="gap:var(--s-5)">
          <span class="fl-logo fl-logo--ini" id="logoPreview" style="width:88px;height:88px;font-size:1.6rem{{ $profile->logo_url ? ";background:url('{$profile->logo_url}') center/cover" : '' }}">{{ $profile->logo_url ? '' : $user->initials }}</span>
          <label class="btn btn-outline btn-sm"><i class="bi bi-image"></i>Choose logo<input type="file" class="sr-only" name="logo" accept="image/*" data-image-preview="logoPreview" data-image-size="512" data-image-name="{{ $user->display_name }}" data-image-note="logoNote"></label>
        </div>
        <p class="help mb-6" id="logoNote" aria-live="polite">A square logo works best.</p><x-error for="logo" />
        <div class="form-grid">
          <div class="field span-2"><label class="label" for="cName">Company name (or your name) <span class="req">*</span></label><input class="input" id="cName" name="display_name" value="{{ old('display_name', $profile->display_name) }}" maxlength="120" autocomplete="organization" required><x-error for="display_name" /></div>
          <div class="field"><label class="label" for="cIndustry">Industry</label><select class="select" id="cIndustry" name="industry"><option value="">Select an industry</option>@foreach (config('marketplace.industries') as $option)<option @selected(old('industry', $profile->industry) === $option)>{{ $option }}</option>@endforeach</select><x-error for="industry" /></div>
          <div class="field"><label class="label" for="cSize">Company size</label><select class="select" id="cSize" name="company_size"><option value="">Select company size</option>@foreach (config('marketplace.company_sizes') as $option)<option @selected(old('company_size', $profile->company_size) === $option)>{{ $option }}</option>@endforeach</select><x-error for="company_size" /></div>
          <x-location id="cCountry" :country="old('country_code', $user->country_code)" :city="old('city', $user->city)" />
          <div class="field"><label class="label" for="cWebsite">Website</label><input class="input" id="cWebsite" name="website" type="url" value="{{ old('website', $profile->website) }}" maxlength="255" placeholder="https://"><x-error for="website" /></div>
          <div class="field span-2"><label class="label" for="cAbout">About <span class="req">*</span></label><textarea class="textarea" id="cAbout" name="about" rows="5" minlength="30" maxlength="3000" placeholder="Tell freelancers about your organisation and the projects you hire for." required>{{ old('about', $profile->about) }}</textarea><x-error for="about" /></div>
        </div>
      </div>
      <div class="card form-section"><div class="form-section__head"><span class="icon-box"><i class="bi bi-person-lines-fill"></i></span><div><h2>Contact person</h2><p>Who freelancers will be working with.</p></div></div>
        <div class="form-grid">
          <div class="field"><label class="label" for="cContact">Full name</label><input class="input" id="cContact" name="contact_name" value="{{ old('contact_name', $profile->contact_name ?? $user->full_name) }}" maxlength="120" autocomplete="name"><x-error for="contact_name" /></div>
          <div class="field"><label class="label" for="cRole">Role</label><input class="input" id="cRole" name="contact_role" value="{{ old('contact_role', $profile->contact_role) }}" maxlength="120" placeholder="e.g. Founder, Project Manager"><x-error for="contact_role" /></div>
        </div>
      </div>
      <div class="form-actions"><button class="btn btn-primary btn-lg" type="submit">{{ $isFirstTime ? 'Save & continue' : 'Save changes' }}</button></div>
    </form>
  </div>
</section>
@endsection
