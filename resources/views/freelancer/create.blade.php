@extends('layouts.app')
@section('title', 'Create your profile')
@php
  $steps = ['Your title', 'Skills', 'Experience', 'Education', 'Languages', 'Rate & availability', 'Location & overview'];
  $limits = config('marketplace.limits');
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <div class="fl-page-head"><div><h1>Create your freelancer profile</h1><p>It takes about 10 minutes. You can edit everything later from “Edit profile”.</p></div></div>
    <div class="fl-wizard">
      <ol class="card fl-steps" id="steps">
        @foreach ($steps as $label)<li><span class="fl-steps__n">{{ $loop->iteration }}</span>{{ $label }}</li>@endforeach
      </ol>
      <form class="card form-section" id="wizard" action="{{ route('freelancer.profile.store') }}" novalidate onsubmit="return false">
        <div class="fl-progress-top"><div class="row-between"><span id="stepLabel"></span></div><div class="progress"><span id="stepBar"></span></div></div>

        <div class="fl-step-panel" data-step="1"><h2>What kind of work do you do?</h2><p>Your title is the first thing clients see. Make it specific.</p>
          <div class="form-stack">
            <div class="field"><label class="label" for="wTitle">Professional title <span class="req">*</span></label><input class="input" id="wTitle" maxlength="120" placeholder="e.g. Laravel & Vue.js Developer"></div>
            <div class="field"><label class="label" for="wCategory">Main category <span class="req">*</span></label><select class="select" id="wCategory"><option value="">Select a category</option>@foreach ($categories as $category)<option value="{{ $category->slug }}">{{ $category->name }}</option>@endforeach</select></div>
            <div class="field"><span class="label">Experience level</span><div class="fl-choice">
              @foreach (['entry' => ['bi-mortarboard', 'New to this field'], 'intermediate' => ['bi-person-check', 'Solid experience'], 'expert' => ['bi-trophy', 'Deep expertise']] as $value => [$icon, $hint])
                <label><input type="radio" name="level" value="{{ $value }}" @checked($loop->first)><span class="fl-choice__box"><i class="bi {{ $icon }}"></i><strong>{{ config("marketplace.levels.$value") }}</strong><span>{{ $hint }}</span></span></label>
              @endforeach
            </div></div>
          </div>
        </div>

        <div class="fl-step-panel" data-step="2" hidden><h2>Add your top skills</h2><p>Add {{ $limits['skills_min'] }}–{{ $limits['skills_max'] }} skills. Type any skill and press Enter, or pick from the suggestions.</p><div id="wSkills"></div></div>

        <div class="fl-step-panel" data-step="3" hidden><h2>Work experience</h2><p>Add as many roles as you need, or choose that you’re new to the field.</p>
          <div class="form-stack" data-rows="experiences"></div>
          <button class="btn btn-outline btn-sm mt-4" type="button" data-add-row="experiences"><i class="bi bi-plus-lg"></i>Add another role</button>
          <label class="check mt-4"><input type="checkbox" id="noExperience"> I’m new and don’t have work experience yet</label>
        </div>

        <div class="fl-step-panel" data-step="4" hidden><h2>Education <span class="help">(optional)</span></h2><p>Add your highest qualification, or leave this empty and add it later.</p>
          <div class="form-stack" data-rows="educations"></div>
          <button class="btn btn-outline btn-sm mt-4" type="button" data-add-row="educations"><i class="bi bi-plus-lg"></i>Add another qualification</button>
        </div>

        <div class="fl-step-panel" data-step="5" hidden><h2>Which languages do you speak?</h2><p>Add every language you can work in.</p>
          <div class="form-stack" data-rows="languages"></div>
          <button class="btn btn-outline btn-sm mt-4" type="button" data-add-row="languages"><i class="bi bi-plus-lg"></i>Add another language</button>
        </div>

        <div class="fl-step-panel" data-step="6" hidden><h2>Set your hourly rate</h2><p>Clients see this on your profile. You can still propose a different price per project.</p><div id="wRate"></div></div>

        <div class="fl-step-panel" data-step="7" hidden><h2>Where are you based?</h2><p>Clients see your city and country. Your phone number and email stay private.</p>
          <div class="form-stack">
            <div class="row" style="gap:var(--s-5);align-items:center"><span class="fl-avatar fl-avatar--ini fl-avatar--xl" id="photoPreview">{{ $user->initials }}</span><label class="btn btn-outline btn-sm"><i class="bi bi-camera"></i>Choose photo<input type="file" class="sr-only" id="photoInput" accept="image/*"></label></div>
            <p class="help mb-0" id="photoNote" aria-live="polite">A clear photo of your face helps clients trust you.</p>
            <div class="form-grid" id="wLocation"></div>
            <div class="field"><label class="label" for="wOverview">Overview <span class="req">*</span></label><textarea class="textarea" id="wOverview" rows="6" maxlength="5000" placeholder="Tell clients what you do best, your experience and how you work… (min. 100 characters)" data-editor></textarea><span class="help">At least 100 characters. Do not add your phone number or email.</span></div>
          </div>
        </div>

        <p class="help text-danger mt-4 mb-0" id="wizardError" role="alert"></p>
        <div class="fl-wizard__nav"><button class="btn btn-ghost" type="button" id="back"><i class="bi bi-arrow-left"></i>Back</button><button class="btn btn-primary" type="submit" id="next"></button></div>
      </form>
    </div>
  </div>
</section>
@endsection
@include('freelancer._script', ['page' => [
  'steps' => $steps,
  'name' => $user->full_name,
  'country' => $user->country_code,
  'city' => $user->city,
  'timeZone' => \App\Support\LocalTime::zone($user->country_code, $user->city),
]])
