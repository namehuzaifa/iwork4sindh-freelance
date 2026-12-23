<!doctype html>
{{-- The signed undertaking on one A4 page, like the paper form, to print or save as PDF. Needs $contract and $back. --}}
@use('App\Models\Undertaking')
@php
  $sides = ['Client' => $contract->client, 'Freelancer' => $contract->freelancer];
  // Usually both signed the same text; if it changed in between, each version gets its own page
  $versions = $contract->undertakings->sortBy('id')->pluck('version')->unique()->whenEmpty(fn ($none) => $none->push(config('undertaking.current')));
@endphp
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Undertaking, contract #{{ $contract->id }} | iWork4Sindh Freelancing</title>
  <link rel="icon" href="{{ asset_v('images/favicon.png') }}">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600&family=Inter:wght@400;600;700&family=Noto+Naskh+Arabic:wght@400;600&display=swap">
  <link rel="stylesheet" href="{{ asset_v('css/undertaking.css') }}">
</head>
<body>
  <div class="bar"><a href="{{ $back }}">← Back to the contract</a><button type="button" id="print">Print or save as PDF</button></div>
  @foreach ($versions as $version)
    @php $texts = Undertaking::document($version); @endphp
    <article class="page">
      <header><div><b>iWork4Sindh</b><h1>Freelancing User Undertaking</h1></div><span>FREELANCING PLATFORM</span></header>
      @foreach ($texts as $code => $text)
        <section lang="{{ $code }}" dir="{{ $text['dir'] }}"><h2>{{ $text['heading'] }}</h2>@foreach ($text['text'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach</section>
      @endforeach
      <div class="agree"><span class="tick" aria-hidden="true">{{ $contract->undertakings->isNotEmpty() ? '✓' : '' }}</span><div>@foreach ($texts as $code => $text)<p lang="{{ $code }}" dir="{{ $text['dir'] }}">{{ $text['agree'] }}</p>@endforeach</div></div>
      <p class="deal">Contract #{{ $contract->id }}: {{ $contract->title }}</p>
      @foreach ($sides as $side => $person)
        @php $signed = $contract->undertakingOf($person); @endphp
        @continue($signed && $signed->version !== $version)
        <div class="signer">
          <h3>{{ $side }}</h3>
          @foreach (['name', 'signature', 'date'] as $part)
            <div>
              <div class="line">
                @if (! $signed)<span class="none">{{ $part === 'signature' ? 'Not signed yet' : '' }}</span>
                @elseif ($part === 'name')<span dir="auto">{{ $signed->name }}</span>
                @elseif ($part === 'date')<span>{{ $signed->signed_at->format('j F Y') }}</span>
                @else<x-signature :undertaking="$signed" />@endif
              </div>
              <small><b>{{ $texts['en']['labels'][$part] }}</b><span lang="ur" dir="rtl">{{ collect($texts)->except('en')->map(fn ($text) => $text['labels'][$part])->join(' / ') }}</span></small>
            </div>
          @endforeach
        </div>
      @endforeach
      <footer>Signed electronically on {{ parse_url(config('app.url'), PHP_URL_HOST) }}. The date and time of each signature are recorded by the website.</footer>
    </article>
  @endforeach
  <script src="{{ asset_v('js/print.js') }}"></script>
</body>
</html>
