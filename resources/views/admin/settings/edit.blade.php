@extends('layouts.admin')
@section('title', 'Site settings')
@section('subtitle', $groups[$group][2])
@push('scripts')<script src="{{ asset_v('js/settings.js') }}"></script>@endpush
@section('content')
<nav class="adm-tabs adm-tabs--page" aria-label="Settings">
  @foreach ($groups as $key => [$label, $icon])<a href="{{ route('admin.settings', $key) }}" @class(['is-active' => $key === $group]) @if ($key === $group) aria-current="page" @endif><i class="bi {{ $icon }}"></i>{{ $label }}</a>@endforeach
</nav>
<div @class(['set-page', 'set-page--preview' => $group === 'branding'])>
  <form class="set" method="post" action="{{ route('admin.settings.update', $group) }}" enctype="multipart/form-data" data-keep id="setForm">
    @csrf @method('PUT')
    @foreach ($groups[$group][3] as $section => $fields)
      <section class="card set__section"><h2>{{ $section }}</h2><div class="set__fields">@foreach ($fields as $key => $field)<x-admin.setting :key="$key" :field="$field" :form="$form" />@endforeach</div></section>
    @endforeach
    <div class="set__bar form-actions"><button class="btn btn-ghost" type="button" data-modal-open="mReset">Original values</button><button class="btn btn-primary" type="submit">Save</button></div>
  </form>
  @if ($group === 'branding')
    <aside class="card set-preview" aria-label="Preview" id="setPreview">
      <h2>Preview</h2>
      <div class="set-preview__page">
        <div class="set-preview__head"><img src="{{ app(\App\Support\Site::class)->image('logo') }}" alt=""><span>{{ site('product') }}</span><b>Sign up</b></div>
        <div class="set-preview__body"><h3>{{ site('hero_title') }}</h3><p>This is how text looks on the website. <a>This is a link</a>.</p><div class="set-preview__card"><strong>Logo design</strong><em>Rs 25,000</em><p>A small card with a price.</p></div><button type="button" tabindex="-1">Post a project</button></div>
        <div class="set-preview__foot"><img src="{{ app(\App\Support\Site::class)->has('logo_dark') ? app(\App\Support\Site::class)->image('logo_dark') : app(\App\Support\Site::class)->image('logo') }}" alt="" @class(['is-white' => ! app(\App\Support\Site::class)->has('logo_dark')])></div>
      </div>
      <p class="help mb-0">The website changes after you press Save.</p>
    </aside>
  @endif
</div>
<x-admin.modal id="mReset" title="Bring back the original values?" :action="route('admin.settings.reset', $group)" method="DELETE" submit="Bring them back" danger>
  <p>Everything on this page (“{{ $groups[$group][0] }}”) goes back to how the website came. Texts and pictures that you entered here are deleted.</p>
</x-admin.modal>
@endsection
