@props(['reviews', 'empty'])
{{-- Feedback left when contracts ended, newest first. Reviewer names only: never contact details. --}}
@forelse ($reviews as $review)
  <div class="fl-review">
    <h3>{{ $review->contract->title }}</h3>
    <div class="fl-review__meta">
      <x-stars :rating="$review->rating" /><b>{{ number_format($review->rating, 1) }}</b>
      <span>{{ $review->created_at->format('M Y') }}</span>
      <span>{{ $review->contract->isFixed() ? 'Fixed price' : 'Hourly' }} · {{ $review->contract->amount_label }}</span>
      <span>By {{ $review->reviewer->display_name }}</span>
    </div>
    @if ($review->comment)<p class="pre-line">“{{ $review->comment }}”</p>@endif
  </div>
@empty
  <p class="text-muted mb-0">{{ $empty }}</p>
@endforelse
