@extends('layouts.app')
@section('title', $item->exists ? 'Edit portfolio project' : 'Add a portfolio project')
@php $limits = config('marketplace.limits'); @endphp
@section('content')
<section class="fl-wrap fl-pf">
  <div class="container">
    <div class="fl-pf__head">
      <div><h1>{{ $item->exists ? 'Edit portfolio project' : 'Add a portfolio project' }}</h1><p>Nothing is on your profile until you press “Publish”.</p></div>
      <a class="btn btn-ghost btn-sm" href="{{ route('freelancer.profile.edit') }}#sec-portfolio"><i class="bi bi-x-lg"></i>Close</a>
    </div>
    <ol class="fl-pf__steps" id="pfSteps">@foreach (['Details', 'Preview', 'Thumbnail'] as $label)<li><span>{{ $loop->iteration }}</span>{{ $label }}</li>@endforeach</ol>
    <form id="pfForm" novalidate onsubmit="return false">
      <div class="fl-pf__details" data-pf-step="1">
        <div class="card form-stack">
          <div class="field"><label class="label" for="pfTitle">Project title <span class="req">*</span></label><input class="input" id="pfTitle" maxlength="120" value="{{ $item->title }}" placeholder="e.g. Online shop for handmade Ajrak"></div>
          <div class="field"><label class="label" for="pfRole">Your role <span class="help">(optional)</span></label><input class="input" id="pfRole" maxlength="120" value="{{ $item->role }}" placeholder="e.g. Front-end developer"></div>
          <div class="field"><label class="label" for="pfDescription">Project description</label><textarea class="textarea" id="pfDescription" rows="8" maxlength="3000" placeholder="What was the goal? What did you do, and what was the result?" data-editor>{{ $item->description }}</textarea><span class="help">Do not add your phone number or email.</span></div>
          <div class="field"><span class="label">Skills and deliverables <span class="help">(up to {{ $limits['portfolio_skills'] }})</span></span><div id="pfSkills"></div></div>
          <div class="field"><label class="label" for="pfUrl">Link to the project <span class="help">(optional)</span></label><input class="input" type="url" id="pfUrl" maxlength="500" value="{{ $item->url }}" placeholder="https://"></div>
        </div>
        <div class="card">
          <h2 class="card-title">Pictures <span class="text-muted" id="pfCount"></span></h2>
          <p class="help">Add up to {{ $limits['portfolio_images'] }} screenshots or photos. 5 or more show your work best. Drag them, or use the arrows, to change the order.</p>
          <div class="fl-pf__pics" id="pfPics"></div>
          <label class="fl-drop mt-4" id="pfDrop"><i class="bi bi-cloud-arrow-up"></i><strong>Add pictures</strong><span>Choose or drop several JPG, PNG or WebP files at once</span><input type="file" class="sr-only" id="pfFiles" accept="image/*" multiple></label>
          <p class="help text-danger mb-0 mt-2" id="pfPicError" role="alert"></p>
        </div>
      </div>
      <div data-pf-step="2" hidden><div class="fl-work" id="pfPreview"></div></div>
      <div class="card" data-pf-step="3" hidden>
        <h2 class="card-title">Choose the thumbnail</h2>
        <p class="text-muted">This picture is on your profile’s project card. Pick a screenshot, drag it to move it, and zoom in or out.</p>
        <div class="fl-crop">
          <div>
            <div class="fl-crop__frame" id="cropFrame" tabindex="0" role="group" aria-label="Thumbnail. Use the arrow keys to move the picture."><img id="cropImage" alt="" draggable="false"></div>
            <div class="fl-crop__zoom">
              <button class="btn btn-outline btn-sm btn-icon" type="button" data-zoom="-10" aria-label="Zoom out"><i class="bi bi-zoom-out"></i></button>
              <input type="range" id="cropZoom" min="0" max="100" step="1" aria-label="Zoom">
              <button class="btn btn-outline btn-sm btn-icon" type="button" data-zoom="10" aria-label="Zoom in"><i class="bi bi-zoom-in"></i></button>
              <button class="btn btn-ghost btn-sm" type="button" id="cropReset">Reset</button>
            </div>
          </div>
          <div>
            <span class="label">Your pictures</span>
            <div class="fl-crop__list" id="cropList"></div>
            <span class="label mt-6">On your profile</span>
            <div class="fl-port fl-crop__card"><div class="fl-port__img"><div class="fl-crop__small"><img id="cropSmall" alt=""></div></div><span id="cropCaption"></span></div>
          </div>
        </div>
      </div>
      <div class="fl-pf__foot">
        <p class="help text-danger mb-0" id="pfError" role="alert"></p>
        <div class="row"><button class="btn btn-ghost" type="button" id="pfBack" hidden><i class="bi bi-arrow-left"></i>Back</button><button class="btn btn-primary" type="submit" id="pfNext"></button></div>
      </div>
    </form>
  </div>
</section>
@endsection
@push('scripts')
@php
  $data = [
      'id' => $item->id,
      'saveUrl' => $item->exists ? route('freelancer.profile.items.update', ['portfolio', $item->id]) : route('freelancer.profile.items.store', 'portfolio'),
      'skills' => $item->skills ?? [],
      'suggestions' => $suggestions,
      'pictures' => $pictures,
      'cover' => $cover,
      'crop' => $item->thumbnail ? $item->crop : null,
      'today' => $item->created_at?->format('j M Y') ?? now()->format('j M Y'),
      'maxPictures' => $limits['portfolio_images'],
      'maxSkills' => $limits['portfolio_skills'],
  ];
@endphp
<script>window.PORTFOLIO = @json($data);</script>
<script src="{{ asset_v('js/portfolio.js') }}"></script>
@endpush
