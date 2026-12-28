{{-- Light or dark: the choice is a cookie of its own for the website and for the admin panel (app.js, Theme::isDark) --}}
@props(['label' => false])
@php $inAdmin = request()->is('admin', 'admin/*'); @endphp
<button type="button" {{ $attributes->class('fl-theme') }} data-theme-toggle="{{ $inAdmin ? 'admin_theme' : 'site_theme' }}" data-path="{{ $inAdmin ? '/admin' : '/' }}" aria-pressed="{{ \App\Support\Theme::isDark() ? 'true' : 'false' }}" @unless ($label) aria-label="Dark mode" title="Light or dark" @endunless><i class="bi bi-moon"></i><i class="bi bi-sun"></i>@if ($label)Dark mode @endif</button>
