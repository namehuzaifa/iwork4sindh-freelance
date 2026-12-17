@if (config('services.google.client_id'))
  <div class="fl-or">or</div>
  <div class="fl-oauth">
    <button class="fl-oauth__btn" type="button" data-google="{{ config('services.google.client_id') }}" data-url="{{ route('google.store') }}"><svg class="fl-gmark" viewBox="0 0 18 18" aria-hidden="true" focusable="false"><path fill="#4285F4" d="M17.64 9.2c0-.64-.06-1.25-.16-1.84H9v3.48h4.84a4.14 4.14 0 0 1-1.8 2.72v2.26h2.92A8.78 8.78 0 0 0 17.64 9.2Z"/><path fill="#34A853" d="M9 18c2.43 0 4.47-.8 5.96-2.18l-2.92-2.26c-.81.54-1.84.86-3.04.86a5.33 5.33 0 0 1-5-3.68H1.03v2.34A8.99 8.99 0 0 0 9 18Z"/><path fill="#FBBC05" d="M4 10.74a5.4 5.4 0 0 1 0-3.48V4.92H1.03a9 9 0 0 0 0 8.16L4 10.74Z"/><path fill="#EA4335" d="M9 3.58c1.32 0 2.51.46 3.44 1.35l2.58-2.59A8.99 8.99 0 0 0 1.03 4.92L4 7.26A5.33 5.33 0 0 1 9 3.58Z"/></svg><span>Continue with Google</span></button>
    <p class="help text-danger text-center" id="googleErr" aria-live="polite"></p>
  </div>
  @push('scripts')<script src="{{ asset_v('js/google.js') }}"></script>@endpush
@endif
