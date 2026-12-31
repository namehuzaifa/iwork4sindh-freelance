{{-- Light or dark: one choice for the website and the admin panel, kept in a cookie (app.js, Theme::isDark) --}}
@props(['label' => false])
<button type="button" {{ $attributes->class('fl-theme') }} data-theme-toggle aria-pressed="{{ \App\Support\Theme::isDark() ? 'true' : 'false' }}" @unless ($label) aria-label="Dark mode" title="Light or dark" @endunless><i class="bi bi-moon"></i><i class="bi bi-sun"></i>@if ($label)Dark mode @endif</button>
