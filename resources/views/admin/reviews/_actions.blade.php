{{-- Hide or show again one review. Needs admin.reviews._modal on the page. --}}
<div class="adm-actions">
  @if ($review->isHidden())
    <form method="post" action="{{ route('admin.reviews.restore', $review) }}" data-confirm="Show this review on the profile again?">@csrf<button class="btn btn-soft btn-sm" type="submit"><i class="bi bi-eye"></i>Show again</button></form>
  @else
    @php $fill = ['_action' => route('admin.reviews.hide', $review)]; @endphp
    <button class="btn btn-outline btn-sm" type="button" data-modal-open="hideReview" data-fill="{{ json_encode($fill) }}"><i class="bi bi-eye-slash"></i>Hide</button>
  @endif
</div>
