{{-- Data for public/assets/js/profile.js, used by the profile wizard and the "Edit profile" page. --}}
@push('scripts')
@php
  $data = $page + [
      'suggestions' => $categories->mapWithKeys(fn ($category) => [$category->slug => $category->skills->pluck('name')]),
      'categories' => $categories->map(fn ($category) => [$category->slug, $category->name]),
      'levels' => config('marketplace.levels'),
      'availabilityOptions' => config('marketplace.availability'),
      'languageLevels' => config('marketplace.language_levels'),
      'limits' => config('marketplace.limits'),
      'degrees' => config('marketplace.degrees'),
  ];
@endphp
<script nonce="{{ csp_nonce() }}">window.PROFILE = @json($data);</script>
<script src="{{ asset_v('js/profile.js') }}"></script>
@endpush
