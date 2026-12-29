@extends('layouts.admin')
@section('title', 'Custom code')
@section('subtitle', 'Your own CSS and JavaScript on every page of the website, without changing files')
@push('scripts')<script src="{{ asset_v('js/settings.js') }}"></script>@endpush
@section('content')
@if ($showsPrevious)
  <div class="adm-alert"><i class="bi bi-clock-history"></i>This is the version from before {{ $previousAt->format('j M Y, g:i A') }}. The website does not use it until you press Save. <a href="{{ route('admin.code') }}">Show the current one</a></div>
@endif
<form class="set" method="post" action="{{ route('admin.code.update') }}" data-keep>
  @csrf @method('PUT')
  <section class="card set__section"><h2>Use it</h2><div class="set__fields">
    <div class="field set__wide"><input type="hidden" name="code_on" value="0"><label class="switch"><input type="checkbox" name="code_on" value="1" @checked($on)><i></i><span>Use this code on the website</span></label><span class="help">This code runs for every visitor. If something looks wrong, switch it off here: it never loads in the admin panel, so you can always get back. While there is JavaScript or HTML here, browsers also accept scripts from other websites on your pages, so only paste code from a service you trust.</span></div>
    @if ($previousAt && ! $showsPrevious)<div class="set__wide"><a class="btn btn-outline btn-sm" href="{{ route('admin.code', ['previous' => 1]) }}"><i class="bi bi-arrow-counterclockwise"></i>Look at the previous version</a></div>@endif
  </div></section>
  @foreach ([
      'code_css' => ['CSS', 'Loads after the styles of the website, so it can change all of them.', ".hx-hero h1 { color: #0A65CC; }"],
      'code_js' => ['JavaScript', 'Loads at the end of every page.', "document.addEventListener('DOMContentLoaded', () => {\n  \n});"],
      'code_head' => ['HTML in <head>', 'For tags that a service asks you to put in the head, such as a chat or verification tag.', '<meta name="…" content="…">'],
      'code_body' => ['HTML before </body>', 'For a chat window or another complete <script> tag.', '<script src="https://…"></script>'],
  ] as $field => [$label, $help, $example])
    <section class="card set__section"><h2>{{ $label }}</h2><div class="set__fields"><div class="field set__wide"><textarea class="textarea is-code" name="{{ $field }}" rows="{{ in_array($field, ['code_css', 'code_js']) ? 14 : 6 }}" aria-label="{{ $label }}" placeholder="{{ $example }}" spellcheck="false" autocomplete="off" data-code>{{ $code[$field] }}</textarea><span class="help">{{ $help }}</span></div></div></section>
  @endforeach
  <section class="card set__section"><h2>Confirm</h2><div class="set__fields"><div class="field"><label class="label" for="codePassword">Your password<span class="req">*</span></label><x-password id="codePassword" name="password" autocomplete="current-password" /><span class="help">Asked every time, because this code can do anything on the website.</span></div></div></section>
  <div class="set__bar form-actions"><button class="btn btn-primary" type="submit">Save</button></div>
</form>
@endsection
