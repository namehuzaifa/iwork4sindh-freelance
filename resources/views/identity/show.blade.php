@extends('layouts.app')
@section('title', 'Identity verification')
@use('App\Models\IdentityCheck')
@use('App\Support\Identity')
@php
  $keepDays = (int) config('marketplace.identity.keep_days');
  $before = $state === 'rejected' && ! $check->isPurged() ? $check : null; // typed before: only the mistake has to be corrected
  $document = $before?->document ?? ($user->country_code === 'PK' ? 'cnic' : 'passport');
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container narrow">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a><i class="bi bi-chevron-right"></i><span aria-current="page">Identity verification</span></nav>
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif

    @if ($state === 'verified')
      <div class="card kyc-status"><span class="icon-box enroll-icon icon-box--green"><i class="bi bi-patch-check-fill"></i></span>
        <h1>Your identity is verified</h1>
        <p class="text-muted mb-0">The “Identity verified” badge is on your profile. {{ $user->isClient() ? 'Freelancers' : 'Clients' }} see only the badge, never your document or your details.</p>
        <p class="help mb-0">Verified on {{ $user->identity_verified_at->format('j M Y') }}@if ($check) with your {{ IdentityCheck::DOCUMENTS[$check->document][0] }} ending in {{ $check->number_end }}@endif. Is your name different now? <a href="{{ route('contact') }}">Contact us</a>.</p>
        <a class="btn btn-primary mt-4" href="{{ $next[0] ?? route('dashboard') }}">{{ $next ? 'Continue to your proposal' : 'Go to dashboard' }}</a></div>
    @elseif ($state === 'pending')
      <div class="card kyc-status"><span class="icon-box enroll-icon"><i class="bi bi-hourglass-split"></i></span>
        <h1>We are checking your documents</h1>
        <p class="text-muted mb-0">Usually this takes 1 to 2 working days. We tell you here and by email.</p>
        <ul class="kyc-track">
          <li class="is-done"><i class="bi bi-check-circle-fill"></i><div><strong>Documents sent</strong><small>{{ $check->created_at->format('j M Y, g:i a') }} · {{ IdentityCheck::DOCUMENTS[$check->document][0] }} ending in {{ $check->number_end }}</small></div></li>
          <li class="is-current"><i class="bi bi-record-circle"></i><div><strong>Check by the {{ site('name') }} team</strong><small>In progress</small></div></li>
          <li><i class="bi bi-circle"></i><div><strong>Badge on your profile</strong><small>After the check</small></div></li>
        </ul>
        @if ($next)<p class="mb-0">You can already send your proposal for “{{ $next[1] }}”.</p>@elseif (Identity::required() && $user->isClient())<p class="mb-0">You can post projects and read proposals in the meantime.</p>@endif
        <a class="btn btn-primary" href="{{ $next[0] ?? route('dashboard') }}">{{ $next ? 'Continue to your proposal' : 'Go to dashboard' }}</a></div>
    @else
      <div class="fl-page-head"><div><h1>Identity verification</h1><p>{{ Identity::required()
        ? ($user->isFreelancer() ? 'You need it to send proposals and to be hired.' : 'You need it to accept a bid and start a contract.')
        : 'Optional. A verified identity gives you a badge, and other people trust you more.' }} It takes about 5 minutes.</p></div></div>
      @if ($state === 'rejected')
        <x-callout tone="bad" icon="bi-x-circle" title="We could not verify your identity" :meta="'Checked on '.$check->reviewed_at?->format('j M Y')">
          <ul class="kyc-reasons">
            @foreach ($check->reasons ?? [] as $reason)@isset (IdentityCheck::REASONS[$reason])<li>{{ IdentityCheck::REASONS[$reason][1] }}</li>@endisset @endforeach
            @if ($check->note)<li class="pre-line">{{ $check->note }}</li>@endif
          </ul>
          @if (in_array('name', $check->reasons ?? [], true))<x-slot:actions><a class="btn btn-outline btn-sm" href="{{ route('settings') }}">Correct my name</a></x-slot:actions> @endif
        </x-callout>
      @endif
      <div class="note mb-6"><i class="bi bi-lock"></i><div>Your documents are stored encrypted. Only the {{ site('name') }} team can open them, and the pictures are deleted {{ $keepDays }} days after the decision. Other users never see them.</div></div>

      <form id="identityForm" method="post" action="{{ route('identity.store') }}" enctype="multipart/form-data" data-keep>
        @csrf
        <div class="card form-section">
          <div class="form-section__head"><span class="icon-box"><i class="bi bi-person-vcard"></i></span><div><h2>1. Your document</h2><p>Enter everything exactly as it is on the document.</p></div></div>
          <fieldset class="field"><legend class="label">Which document do you have?</legend>
            <div class="fl-choice fl-choice--2">
              <label><input type="radio" name="document" value="cnic" @checked($document === 'cnic')><span class="fl-choice__box"><i class="bi bi-person-vcard"></i><strong>CNIC</strong><span>Your original Pakistani CNIC, Smart Card or NICOP.</span></span></label>
              <label><input type="radio" name="document" value="passport" @checked($document === 'passport')><span class="fl-choice__box"><i class="bi bi-passport"></i><strong>Passport</strong><span>A valid passport from any country.</span></span></label>
            </div>
          </fieldset>
          <div class="form-grid mt-6">
            <div class="field span-2" data-for="passport"><label class="label" for="idCountry">Country that issued it <span class="req">*</span></label>
              <select class="select" id="idCountry" name="country_code" required><option value="">Select country</option>@foreach ($countries as $code => $country)<option value="{{ $code }}" @selected($code === ($before?->country_code ?? $user->country_code))>{{ $country['name'] }}</option>@endforeach</select></div>
            <div class="field"><label class="label" for="idName">Full name <span class="req">*</span></label><input class="input" id="idName" name="full_name" value="{{ $before?->full_name ?? $user->full_name }}" minlength="3" maxlength="160" autocomplete="name" required></div>
            <div class="field"><label class="label" for="idNumber"><span data-for="cnic">CNIC number</span><span data-for="passport">Passport number</span> <span class="req">*</span></label><input class="input" id="idNumber" name="number" value="{{ $before?->number_label }}" maxlength="20" autocomplete="off" data-name="The number" required></div>
            <div class="field"><label class="label" for="idBirth">Date of birth <span class="req">*</span></label><input class="input" id="idBirth" name="birth_date" type="date" value="{{ $before?->birth_date }}" min="1900-01-02" max="{{ today()->subDay()->toDateString() }}" autocomplete="bday" required></div>
            <div class="field"><label class="label" for="idExpires">Date of expiry <span class="req">*</span></label><input class="input" id="idExpires" name="expires_on" type="date" value="{{ $before?->expires_on?->toDateString() }}" min="{{ today()->toDateString() }}" data-too-low="This document has expired. Please use one that is still valid." required>
              <label class="check mt-2" data-for="cnic"><input type="checkbox" name="lifetime" value="1" id="idLifetime" @checked($before && $before->document === 'cnic' && ! $before->expires_on)><span>My CNIC says “Lifetime”</span></label></div>
          </div>
        </div>

        <div class="card form-section">
          <div class="form-section__head"><span class="icon-box"><i class="bi bi-camera"></i></span><div><h2>2. Photos of the document</h2><p>Photograph the original. No photocopies, scans or screenshots.</p></div></div>
          <div class="kyc-ups">
            <x-identity-picture name="front" title="Front" text="The side with your photo" label="A photo of the document" />
            <x-identity-picture name="back" title="Back" text="The other side of your CNIC" label="A photo of the back" data-for="cnic" />
          </div>
          <div class="kyc-tips mt-6">
            <div><i class="bi bi-check-circle text-primary"></i>All four corners visible</div><div><i class="bi bi-check-circle text-primary"></i>Text sharp and readable</div>
            <div><i class="bi bi-check-circle text-primary"></i>No glare, blur or fingers</div><div><i class="bi bi-check-circle text-primary"></i>Not expired</div>
          </div>
        </div>

        <div class="card form-section">
          <div class="form-section__head"><span class="icon-box"><i class="bi bi-person-bounding-box"></i></span><div><h2>3. Selfie with the document</h2><p>Hold the document next to your face, with your photo on it to the camera.</p></div></div>
          <div class="field kyc-selfie" id="selfie">
            <div class="kyc-selfie__frame"><i class="bi bi-person-square" data-selfie-empty></i><video playsinline muted hidden></video><img alt="Your selfie" hidden><b data-selfie-count aria-live="assertive" hidden></b></div>
            <div>
              <ul class="kyc-reasons"><li>Good light, your face clearly visible</li><li>Take off sunglasses, cap or mask</li><li>Do not cover your face or the photo on the document</li></ul>
              <div class="kyc-selfie__controls">
                <button class="btn btn-primary" type="button" data-selfie-open><i class="bi bi-camera-video"></i>Open camera</button>
                <button class="btn btn-primary" type="button" data-selfie-take hidden><i class="bi bi-camera"></i>Take selfie</button>
                <button class="btn btn-outline" type="button" data-selfie-again hidden><i class="bi bi-arrow-repeat"></i>Take it again</button>
              </div>
              <p class="help mt-4 mb-0" data-selfie-note aria-live="polite">The browser asks for permission to use the camera. No camera on this computer? Open this page on your phone.</p>
            </div>
            <input class="sr-only" type="file" name="selfie" accept="image/jpeg" tabindex="-1" aria-label="Selfie" data-required="Please take the selfie with your camera.">
          </div>
        </div>

        <div class="card form-section">
          <label class="check"><input type="checkbox" name="consent" value="1" required><span>{{ Identity::consent() }} See our <a href="{{ route('privacy') }}" target="_blank">Privacy Policy</a>.</span></label>
          <div class="form-actions"><a class="btn btn-ghost" href="{{ route('dashboard') }}">Not now</a><button class="btn btn-primary" type="submit"><i class="bi bi-shield-check"></i>Send for checking</button></div>
        </div>
      </form>
      @push('scripts')<script src="{{ asset_v('js/identity.js') }}"></script>@endpush
    @endif
  </div>
</section>
@endsection
