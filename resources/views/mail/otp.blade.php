@php
  [$heading, $why, $ignore] = match ($purpose) {
      'login' => ['Your log-in code', 'use this code to finish logging in to your '.site('full_name').' account:', 'If you did not try to log in, change your password now: someone else knows it.'],
      'email' => ['Confirm your new email', 'use this code to make this address the email of your '.site('full_name').' account:', 'If you did not ask for this, you can ignore this email. Nothing changes.'],
      default => ['Confirm your email', 'use this code to finish creating your '.site('full_name').' account:', 'If you did not sign up, you can ignore this email.'],
  };
@endphp
<x-mail::message>
# {{ $heading }}

Hello {{ $user->first_name }}, {{ $why }}

<x-mail::panel>
<div style="font-size:30px;font-weight:700;letter-spacing:8px;text-align:center">{{ $code }}</div>
</x-mail::panel>

The code works for {{ $minutes }} minutes. Never share it with anyone, including people who say they are from {{ site('name') }}.

{{ $ignore }}

{{ site('full_name') }}
</x-mail::message>
