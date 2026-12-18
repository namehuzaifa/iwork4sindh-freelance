@extends('layouts.admin')
@section('title', 'Reviews')
@section('subtitle', 'Feedback left when contracts end. Hide a review that is abusive, shares contact details or is not about the work.')
@section('content')
<div class="card card--flush">
  <form class="adm-filters" data-auto>
    <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Words, contract or person" aria-label="Search">
    <select class="select" name="rating" aria-label="Rating"><option value="">Any rating</option><option value="low" @selected(request('rating') === 'low')>1–2 stars</option>@for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected(request('rating') === (string) $i)>{{ $i }} {{ Str::plural('star', $i) }}</option>@endfor</select>
    <select class="select" name="state" aria-label="Shown or hidden"><option value="">Shown and hidden</option><option value="visible" @selected(request('state') === 'visible')>Shown on profiles</option><option value="hidden" @selected(request('state') === 'hidden')>Hidden</option></select>
    <button class="btn btn-primary btn-sm" type="submit">Search</button>
    @if (request()->hasAny(['q', 'rating', 'state']))<a class="btn btn-ghost btn-sm" href="{{ route('admin.reviews.index') }}">Clear</a>@endif
  </form>
  @if ($reviews->isEmpty())
    <x-empty icon="bi-star" title="No reviews found" text="Reviews appear when contracts end." />
  @else
    <p class="adm-count">{{ number_format($reviews->total()) }} {{ Str::plural('review', $reviews->total()) }}</p>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Rating</th><th>Review</th><th>From → for</th><th>Date</th><th><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
        @foreach ($reviews as $review)
          <tr>
            <td class="nowrap"><x-stars :rating="$review->rating" /> <b>{{ $review->rating }}</b></td>
            <td style="min-width:280px">
              @if ($review->comment)<p class="pre-line mb-0">“{{ Str::limit($review->comment, 300) }}”</p>@else<span class="text-muted">No comment</span>@endif
              <div class="help"><a href="{{ route('admin.contracts.show', $review->contract) }}">{{ $review->contract->title }}</a></div>
              @if ($review->isHidden())<div class="help"><span class="fl-status fl-status--bad">Hidden</span> {{ $review->hidden_reason }}</div>@endif
            </td>
            <td style="min-width:180px"><a href="{{ route('admin.users.show', $review->reviewer) }}">{{ $review->reviewer->display_name }}</a> → <a href="{{ route('admin.users.show', $review->reviewee) }}">{{ $review->reviewee->display_name }}</a></td>
            <td class="nowrap">{{ $review->created_at->format('j M Y') }}</td>
            <td>@include('admin.reviews._actions')</td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $reviews->links() }}
  @endif
</div>
@include('admin.reviews._modal')
@endsection
