<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>@yield('title') | iWork4Sindh Freelancing</title>
  <meta name="description" content="@yield('description', 'Hire freelancers and find freelance work worldwide with iWork4Sindh.')">
  @stack('meta')
  <link rel="icon" href="{{ asset_v('images/favicon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="{{ asset_v('css/main.css') }}">
  <link rel="stylesheet" href="{{ asset_v('css/freelancing.css') }}">
  <link rel="stylesheet" href="{{ asset_v('css/site.css') }}">
  @stack('styles')
</head>
<body data-page="freelance">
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
  <script>window.APP = @json($app);</script>
  <script src="{{ asset_v('js/app.js') }}"></script>
  <script src="{{ asset_v('js/select.js') }}"></script>
  <script src="{{ asset_v('js/editor.js') }}"></script>
  @stack('scripts')
</body>
</html>
