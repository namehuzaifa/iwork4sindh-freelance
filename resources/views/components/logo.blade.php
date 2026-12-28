{{-- The logo in a header. A logo chosen by an admin gets a second version for dark mode: the one for dark backgrounds, or else the same in white. --}}
@php
  $site = app(\App\Support\Site::class);
  $second = $site->has('logo_dark') || $site->has('logo');
@endphp
<img {{ $attributes->class(['is-light-logo' => $second]) }} src="{{ $site->image('logo') }}" alt="{{ site('name') }}">@if ($second)<img {{ $attributes->class(['is-dark-logo', 'is-white' => ! $site->has('logo_dark')]) }} src="{{ $site->image($site->has('logo_dark') ? 'logo_dark' : 'logo') }}" alt="{{ site('name') }}" loading="lazy">@endif
