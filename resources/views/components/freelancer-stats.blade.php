@props(['profile', 'rate' => true])
{{-- "Rs 2,000/hr · ★ 4.9 (12) · 28 jobs". Load lists withStats(), so each card needs no query. --}}
@php ['rating' => $rating, 'reviews' => $reviews, 'jobs' => $jobs] = $profile->stats(); @endphp
<ul {{ $attributes->class('fl-nums') }}>
  @if ($rate)<li><b>{{ \App\Support\Money::format($profile->hourly_rate, $profile->rate_currency) }}</b>/hr</li>@endif
  @if ($reviews)<li aria-label="Rated {{ number_format($rating, 1) }} out of 5 from {{ $reviews }} {{ Str::plural('review', $reviews) }}"><i class="bi bi-star-fill fl-star-gold"></i><b>{{ number_format($rating, 1) }}</b> ({{ number_format($reviews) }})</li>@endif
  @if ($jobs)<li><i class="bi bi-briefcase"></i><b>{{ number_format($jobs) }}</b> {{ Str::plural('job', $jobs) }} done</li>@endif
  @if (! $jobs && ! $reviews)<li><i class="bi bi-stars text-primary"></i>New freelancer</li>@endif
</ul>
