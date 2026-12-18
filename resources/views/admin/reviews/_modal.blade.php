<x-admin.modal id="hideReview" title="Hide this review" submit="Hide review" danger>
  <p class="text-muted mb-0">The review disappears from the profile and no longer counts in the rating. The person who wrote it is told the reason. You can show it again at any time.</p>
  <div class="field"><label class="label" for="hideReason">Reason (the reviewer sees this) <span class="req">*</span></label><textarea class="textarea" id="hideReason" name="reason" rows="3" minlength="5" maxlength="500" required></textarea></div>
</x-admin.modal>
