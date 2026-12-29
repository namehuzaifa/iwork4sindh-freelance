@extends('layouts.app')
@section('title', $service->exists ? 'Edit service' : 'Add a service')
@php
  $limits = config('marketplace.limits');
  $currencies = config('marketplace.currencies');
@endphp
@section('content')
<section class="fl-wrap fl-pf">
  <div class="container narrow">
    <div class="fl-pf__head">
      <div><h1>{{ $service->exists ? 'Edit service' : 'Add a service' }}</h1><p>One thing you do well, at a fixed price. It shows on your profile, and clients can order it without posting a project.</p></div>
      <a class="btn btn-ghost btn-sm" href="{{ route('freelancer.profile.edit') }}#sec-services"><i class="bi bi-x-lg"></i>Close</a>
    </div>
    <form id="svForm" novalidate onsubmit="return false">
      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-pencil-square"></i></span><div><h2>What do you offer?</h2><p>Say it the way a client would search for it.</p></div></div>
        <div class="form-stack">
          <div class="field"><label class="label" for="svTitle">Title <span class="req">*</span></label><input class="input" id="svTitle" data-field="title" maxlength="80" value="{{ $service->title }}" placeholder="e.g. I will design a logo for your shop"></div>
          <div class="field"><label class="label" for="svCategory">Category <span class="req">*</span></label><select class="select" id="svCategory" data-field="category"><option value="">Select a category</option>@foreach ($categories as $category)<option value="{{ $category->slug }}" @selected($category->id === $service->category_id)>{{ $category->name }}</option>@endforeach</select></div>
          <div class="field"><span class="label">Skills <span class="req">*</span> <span class="help">(up to {{ $limits['service_skills'] }})</span></span><input type="hidden" data-field="skills"><div id="svSkills"></div></div>
          <div class="field"><label class="label" for="svDescription">Description <span class="req">*</span></label><textarea class="textarea" id="svDescription" data-field="description" rows="8" maxlength="4000" data-editor placeholder="What does the client get? How do you work? Why should they choose you?">{{ $service->description }}</textarea><span class="help">At least 100 characters. Do not add your phone number or email.</span></div>
        </div>
      </div>

      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box icon-box--green"><i class="bi bi-box-seam"></i></span><div><h2>Packages and prices</h2><p>One package is enough. With three, clients can choose what fits their budget.</p></div></div>
        <div class="field" style="max-width:320px"><label class="label" for="svCurrency">Currency</label><select class="select" id="svCurrency" data-field="currency">@foreach ($currencies as $code => $currency)<option value="{{ $code }}" @selected($code === $service->currency)>{{ $currency['label'] }}</option>@endforeach</select></div>
        <div class="fl-packs mt-6" id="svPackages"></div>
        <button class="btn btn-outline btn-sm mt-4" type="button" id="svAddPackage"><i class="bi bi-plus-lg"></i>Add another package</button>
        <h3 class="fl-pf__sub">What is included <span class="help">(optional, up to {{ $limits['service_features'] }} lines)</span></h3>
        <p class="help">Add a line for each thing the client gets, then tick the packages that have it. For example “Source file” or “Social media kit”.</p>
        <div id="svFeatures"></div>
        <button class="btn btn-outline btn-sm mt-4" type="button" id="svAddFeature"><i class="bi bi-plus-lg"></i>Add a line</button>
      </div>

      <div class="card form-section" id="svPictures">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-images"></i></span><div><h2>Pictures <span class="text-muted" data-pics-count></span></h2><p>Show real results. The first picture is on your service’s card.</p></div></div>
        <div class="field"><input type="hidden" data-field="images"><x-picture-box /></div>
      </div>

      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-list-check"></i></span><div><h2>What do you need from the client?</h2><p>Optional. Clients see this when they order, so you can start without asking again.</p></div></div>
        <div class="field"><label class="label" for="svNeeds">Ask for</label><textarea class="textarea" id="svNeeds" data-field="needs" rows="4" maxlength="1500" data-editor placeholder="e.g. The name of your shop, colours you like, and one logo you admire">{{ $service->needs }}</textarea></div>
      </div>

      <div class="card form-section">
        <div class="form-section__head"><span class="icon-box"><i class="bi bi-question-circle"></i></span><div><h2>Questions and answers</h2><p>Optional. Answer what clients usually ask, up to {{ $limits['service_faqs'] }}.</p></div></div>
        <div class="form-stack" id="svFaqs"></div>
        <button class="btn btn-outline btn-sm mt-4" type="button" id="svAddFaq"><i class="bi bi-plus-lg"></i>Add a question</button>
      </div>

      <div class="fl-pf__foot">
        <p class="help text-danger mb-0" id="svError" role="alert"></p>
        <div class="row"><a class="btn btn-ghost" href="{{ route('freelancer.profile.edit') }}#sec-services">Cancel</a><button class="btn btn-primary" type="submit" id="svSave"><i class="bi bi-check2-circle"></i>{{ $service->exists ? 'Save changes' : 'Publish service' }}</button></div>
      </div>
    </form>
  </div>
</section>
@endsection
@push('scripts')
@php
  $data = [
      'method' => $service->exists ? 'PUT' : 'POST',
      'saveUrl' => $service->exists ? route('my-services.update', $service->id) : route('my-services.store'),
      'skills' => $service->skills ?? [],
      'mySkills' => $mySkills,
      'suggestions' => $categories->mapWithKeys(fn ($category) => [$category->slug => $category->skills->pluck('name')]),
      'packages' => $service->packages ?? [],
      'features' => $service->features ?? [],
      'faqs' => $service->faqs ?? [],
      'pictures' => array_map(fn ($path, $url) => ['name' => basename($path), 'url' => $url], $service->images ?? [], $service->image_urls),
      'symbols' => array_map(fn ($currency) => $currency['symbol'], $currencies),
      'max' => ['skills' => $limits['service_skills'], 'packages' => $limits['service_packages'], 'features' => $limits['service_features'], 'faqs' => $limits['service_faqs'], 'pictures' => $limits['service_images']],
  ];
@endphp
<script nonce="{{ csp_nonce() }}">window.SERVICE = @json($data);</script>
<script src="{{ asset_v('js/pictures.js') }}"></script>
<script src="{{ asset_v('js/service.js') }}"></script>
@endpush
