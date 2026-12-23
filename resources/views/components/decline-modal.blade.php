@props(['action', 'title', 'text', 'submit', 'example' => 'e.g. I can do it for Rs 60,000 in three weeks'])
{{-- A freelancer says no and gives a reason; the answer is read by App\Support\DeclineReason. Opened with data-modal-open="declineModal" --}}
<div class="modal" id="declineModal" @unless ($errors->decline->any()) hidden @endunless role="dialog" aria-modal="true" aria-labelledby="dcTitle">
  <div class="modal__box">
    <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <h2 id="dcTitle">{{ $title }}</h2><p class="text-muted">{{ $text }}</p>
    <form method="post" action="{{ $action }}" data-once>
      @csrf
      <fieldset class="field"><legend class="label">Why are you declining? <span class="req">*</span></legend>
        <div class="fl-reasons">
          @foreach (\App\Models\Offer::DECLINE_REASONS as $code => $reason)
            <label class="check"><input type="radio" name="reason_code" value="{{ $code }}" required @checked(old('reason_code') === $code)> {{ $reason }}</label>
          @endforeach
        </div>
        @error('reason_code', 'decline')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
      </fieldset>
      <div class="field"><label class="label" for="dcReason">Tell the client more <span class="help">(optional, needed for “Another reason”)</span></label><textarea class="textarea" id="dcReason" name="reason" rows="3" maxlength="250" placeholder="{{ $example }}">{{ old('reason') }}</textarea>
        @error('reason', 'decline')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror</div>
      <div class="form-actions"><button class="btn btn-ghost" type="button" data-modal-close>Cancel</button><button class="btn btn-primary" type="submit">{{ $submit }}</button></div>
    </form>
  </div>
</div>
