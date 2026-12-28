@extends('layouts.admin')
@section('title', 'SEO')
@section('subtitle', 'How the website looks in Google and when people share a link')
@push('scripts')<script src="{{ asset_v('js/settings.js') }}"></script>@endpush
@section('actions')
  <a class="btn btn-outline btn-sm" href="{{ route('sitemap') }}" target="_blank" rel="noopener">Sitemap</a><a class="btn btn-outline btn-sm" href="{{ route('robots') }}" target="_blank" rel="noopener">robots.txt</a>
@endsection
@section('content')
<form class="set" method="post" action="{{ route('admin.seo.update') }}" enctype="multipart/form-data" data-keep data-seo data-ending="{{ trim((string) site('seo_ending')) ?: site('full_name') }}">
  @csrf @method('PUT')
  @foreach (['pages' => ['Pages', 'Title and description of each page. Leave a field empty to get the original text back.', $pages], 'templates' => ['Profiles, projects and services', 'These pages are made from what people enter. A word in {brackets} is replaced by the real text of each page.', $templates]] as $list => [$heading, $text, $rows])
    <section class="card card--flush"><div class="card-head"><div><h2 class="card-title">{{ $heading }}</h2><p class="text-muted mb-0">{{ $text }}</p></div></div>
      @foreach ($rows as $route => $page)
        @php $name = $list.'['.str_replace('.', '-', $route).']'; $id = 'seo-'.str_replace('.', '-', $route); @endphp
        <details class="seo-page" data-seo-page>
          <summary><i class="bi bi-chevron-right"></i><strong>{{ $page['name'] }}</strong><span data-seo-shown>{{ $page['title'] }}</span><em class="fl-status fl-status--draft" data-seo-hidden @if ($page['index']) hidden @endif>Not in search engines</em></summary>
          <div class="seo-page__in">
            <div class="set__fields set__fields--one">
              <div class="field"><label class="label" for="{{ $id }}-t">Title</label><input class="input" id="{{ $id }}-t" name="{{ $name }}[title]" value="{{ $page['title'] }}" maxlength="150" data-seo-title data-original="{{ config('site.seo_'.$list)[$route][1] }}"><span class="help" data-seo-count="60"></span></div>
              <div class="field"><label class="label" for="{{ $id }}-d">Description</label><textarea class="textarea" id="{{ $id }}-d" name="{{ $name }}[description]" rows="3" maxlength="400" data-seo-text data-original="{{ config('site.seo_'.$list)[$route][2] }}">{{ $page['description'] }}</textarea><span class="help" data-seo-count="160"></span></div>
              @if ($page['words'])<div class="seo-words"><span class="help">Words you can use:</span>@foreach ($page['words'] as $word)<button class="chip" type="button" data-seo-word>{{ '{'.$word.'}' }}</button>@endforeach</div>@endif
              <div class="field"><input type="hidden" name="{{ $name }}[index]" value="0"><label class="switch"><input type="checkbox" name="{{ $name }}[index]" value="1" @checked($page['index']) data-seo-index><i></i><span>Show in search engines</span></label></div>
            </div>
            <div class="seo-look" aria-label="How it can look in Google"><small>{{ parse_url(url('/'), PHP_URL_HOST) }}{{ Route::getRoutes()->getByName($route)?->uri() === '/' ? '' : ' › '.str_replace('/', ' › ', trim(preg_replace('/\{[^}]+\}/', '…', (string) Route::getRoutes()->getByName($route)?->uri()), '/')) }}</small><strong data-seo-look-title></strong><p data-seo-look-text></p></div>
          </div>
        </details>
      @endforeach
    </section>
  @endforeach
  @foreach (config('site.seo') as $section => $fields)
    <section class="card set__section"><h2>{{ $section }}</h2><div class="set__fields">@foreach ($fields as $key => $field)<x-admin.setting :key="$key" :field="$field" :form="$form" />@endforeach</div></section>
  @endforeach
  <div class="set__bar form-actions"><button class="btn btn-primary" type="submit">Save</button></div>
</form>
@endsection
