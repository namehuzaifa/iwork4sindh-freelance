{{-- Standalone on purpose: it must work even when the database or session does not. --}}
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} | iWork4Sindh Freelancing</title>
  <link rel="icon" href="/assets/images/favicon.png">
  <link rel="stylesheet" href="{{ asset_v('css/main.css') }}"><link rel="stylesheet" href="{{ asset_v('css/site.css') }}">
</head>
<body style="background:var(--gray-50);min-height:100vh;display:grid;place-items:center;padding:24px">
  <main class="card soon">
    <a href="/"><img src="/assets/images/logo-wordmark.png" alt="iWork4Sindh" width="200" style="margin:0 auto 28px"></a>
    <p class="text-muted" style="margin:0">Error {{ $code }}</p>
    <h1 style="font-size:var(--fs-2xl)">{{ $title }}</h1>
    <p class="text-muted">{{ $text }}</p>
    <a class="btn btn-primary" href="/">Back to home</a>
  </main>
</body>
</html>
