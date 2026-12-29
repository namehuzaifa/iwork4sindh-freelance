@php
  $inAdmin = request()->is('admin', 'admin/*');
  $text = fn (string $section) => html_entity_decode((string) $__env->yieldContent($section), ENT_QUOTES | ENT_HTML5); // sections are escaped already
  $seo = $inAdmin ? null : \App\Support\Seo::head(request(), trim($text('title')), trim($text('description')));
  $theme = $inAdmin ? '' : \App\Support\Theme::css();
  $hasDark = $inAdmin || auth('web')->check(); // visitors have no button for it
  $look = app(\App\Support\Site::class);
  $track = $inAdmin ? null : fn (string $key) => site($key) ?: null;
@endphp
<!doctype html>
<html lang="en"{!! \App\Support\Theme::isDark() ? ' data-theme="dark"' : '' !!}>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  @if ($seo)
    <title>{{ $seo['title'] }}</title>
    @if ($seo['description'])<meta name="description" content="{{ $seo['description'] }}">@endif
    <link rel="canonical" href="{{ $seo['url'] }}">
    @unless ($seo['index'])<meta name="robots" content="noindex, nofollow">@endunless
    <meta property="og:type" content="website"><meta property="og:site_name" content="{{ site('full_name') }}">
    <meta property="og:title" content="{{ $seo['title'] }}">@if ($seo['description'])<meta property="og:description" content="{{ $seo['description'] }}">@endif <meta property="og:url" content="{{ $seo['url'] }}">
    @if ($seo['image'])<meta property="og:image" content="{{ $seo['image'] }}">@endif
    <meta name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
    @if ($track('google_verification'))<meta name="google-site-verification" content="{{ site('google_verification') }}">@endif
    @if ($track('bing_verification'))<meta name="msvalidate.01" content="{{ site('bing_verification') }}">@endif
    <meta name="theme-color" content="{{ site('color_primary') }}">
  @else
    <title>@yield('title') | {{ site('full_name') }}</title>
  @endif
  @stack('meta')
  <link rel="icon" href="{{ $look->image('favicon') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="{{ $inAdmin ? \App\Support\Theme::url(['Inter']) : \App\Support\Theme::fontsUrl(request()->routeIs('home')) }}">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="{{ asset_v('css/main.css') }}">
  <link rel="stylesheet" href="{{ asset_v('css/freelancing.css') }}">
  <link rel="stylesheet" href="{{ asset_v('css/site.css') }}">
  @stack('styles')
  @if ($hasDark)<link rel="stylesheet" href="{{ asset_v('css/dark.css') }}" media="screen">@endif
  @if ($theme)<style>{!! $theme !!}</style>@endif
  @unless ($inAdmin)
    @include('partials.tracking')
    @if ($css = \App\Support\CustomCode::url('css'))<link rel="stylesheet" href="{{ $css }}">@endif
    {!! \App\Support\CustomCode::html('code_head') !!}
  @endunless
</head>
<body data-page="freelance">
  @unless ($inAdmin)@include('partials.notice')@endunless
  @yield('body')
  @php
    $app = [
        'csrf' => csrf_token(),
        'currencies' => array_map(fn ($currency) => $currency['symbol'], config('marketplace.currencies')),
        'countries' => \App\Models\Country::options()->map(fn ($country, $code) => [$code, $country['name']])->values(),
        'citiesUrl' => route('locations.cities', '__', false),
        'presenceUrl' => auth('web')->check() ? route('presence', [], false) : null,
        'limits' => config('marketplace.limits'),
    ];
  @endphp
  <script nonce="{{ csp_nonce() }}">window.APP = @json($app);</script>
  <script src="{{ asset_v('js/app.js') }}"></script>
  <script src="{{ asset_v('js/select.js') }}"></script>
  <script src="{{ asset_v('js/editor.js') }}"></script>
  @stack('scripts')
  @unless ($inAdmin)
    @if ($js = \App\Support\CustomCode::url('js'))<script src="{{ $js }}"></script>@endif
    {!! \App\Support\CustomCode::html('code_body') !!}
  @endunless
</body>
</html>
