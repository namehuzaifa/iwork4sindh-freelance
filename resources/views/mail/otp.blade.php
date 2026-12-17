<x-mail::message>
# Confirm your email

Hello {{ $user->first_name }}, use this code to finish creating your iWork4Sindh Freelancing account:

<x-mail::panel>
<div style="font-size:30px;font-weight:700;letter-spacing:8px;text-align:center">{{ $code }}</div>
</x-mail::panel>

The code works for {{ $minutes }} minutes. Never share it with anyone, including people who say they are from iWork4Sindh.

If you did not sign up, you can ignore this email.

iWork4Sindh Freelancing
</x-mail::message>
