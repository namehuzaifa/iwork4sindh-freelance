@props(['user', 'short' => false])
{{-- Only when the identity check is on and an admin has verified this person (App\Support\Identity) --}}
@if (\App\Support\Identity::badge($user))<span {{ $attributes->class(['fl-verified', 'fl-verified--short' => $short]) }} title="Our team checked this person’s identity document"><i class="bi bi-patch-check-fill" aria-hidden="true"></i><span @class(['sr-only' => $short])>Identity verified</span></span>@endif
