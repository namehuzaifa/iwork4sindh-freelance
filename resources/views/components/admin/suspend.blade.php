{{-- The dialog behind "Suspend" of <x-admin.person-actions>, which fills in the person --}}
<x-admin.modal id="suspend" title="Suspend this account" submit="Suspend account" danger>
  <p class="text-muted mb-0"><strong data-text="person">This person</strong> will be logged out and the public profile will be hidden. You can reactivate the account at any time.</p>
  <div class="field"><label class="label" for="reason">Reason (only admins see this) <span class="req">*</span></label><textarea class="textarea" id="reason" name="reason" rows="3" minlength="5" maxlength="500" required></textarea></div>
</x-admin.modal>
