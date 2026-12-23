@props(['id' => 'sign'])
{{--
  "Freelancing User Undertaking" with its signature: put it inside a form. The text is in config/undertaking.php, the
  rules are App\Models\Undertaking::rules(), the signature pad is js/sign.js. The date is the server's.
  A signature the person gave before is filled in, so the next time they only read and tick the box.
--}}
@use('App\Models\Undertaking')
@php
  $me = auth('web')->user();
  $last = $me->undertakings()->latest('id')->first();
  $texts = Undertaking::document();
  $language = old('sign_language', $last?->language ?? 'en');
  $signature = $last ? ($last->signature ?? Undertaking::TYPED) : '';
@endphp
@include('undertakings._fonts')
@pushOnce('scripts')<script src="{{ asset_v('js/sign.js') }}"></script>@endPushOnce
<div class="fl-und" data-undertaking>
  <div class="fl-und__paper">
    <div class="tabs fl-und__langs" role="group" aria-label="Language of the undertaking">
      @foreach ($texts as $code => $text)<button type="button" lang="{{ $code }}" data-und-lang="{{ $code }}" aria-pressed="{{ $code === $language ? 'true' : 'false' }}" @class(['is-active' => $code === $language])>{{ $text['language'] }}</button>@endforeach
    </div>
    @foreach ($texts as $code => $text)
      <div class="fl-und__text" lang="{{ $code }}" dir="{{ $text['dir'] }}" data-und-text="{{ $code }}" @if ($code !== $language) hidden @endif>
        <h3>{{ $text['heading'] }}</h3>
        @foreach ($text['text'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
      </div>
    @endforeach
  </div>
  <label class="check fl-und__agree"><input type="checkbox" name="sign_agree" value="1" required data-required="Please read the undertaking and tick this box to continue.">
    <span>@foreach ($texts as $code => $text)<span class="fl-und__line" lang="{{ $code }}" dir="{{ $text['dir'] }}" data-und-text="{{ $code }}" @if ($code !== $language) hidden @endif>{{ $text['agree'] }}</span>@endforeach</span></label>
  @error('sign_agree')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
  <div class="fl-und__who">
    <div class="field"><label class="label" for="{{ $id }}Name">Full name <span class="req">*</span></label>
      <input class="input" id="{{ $id }}Name" name="sign_name" value="{{ old('sign_name', $last?->name ?? $me->full_name) }}" minlength="3" maxlength="120" autocomplete="name" required data-required="Please write your full name.">
      @error('sign_name')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror</div>
    <div class="field"><label class="label" for="{{ $id }}Date">Date</label><input class="input" id="{{ $id }}Date" value="{{ now()->format('j F Y') }}" readonly tabindex="-1"></div>
  </div>
  <div class="field" data-sign>
    <div class="row-between"><span class="label mb-0" id="{{ $id }}Label">Signature <span class="req">*</span></span>
      <div class="tabs fl-sign__modes" role="group" aria-label="How to sign"><button type="button" data-sign-mode="draw"><i class="bi bi-pen"></i> Draw</button><button type="button" data-sign-mode="type"><i class="bi bi-fonts"></i> Type</button></div></div>
    <div class="fl-sign" data-sign-pad>
      <svg viewBox="0 0 {{ Undertaking::WIDTH }} {{ Undertaking::HEIGHT }}" role="img" aria-labelledby="{{ $id }}Label"><path d=""/></svg>
      <span class="fl-sign__typed" data-sign-typed hidden></span>
      <span class="fl-sign__hint" data-sign-hint>Sign here with your finger or mouse</span>
    </div>
    <button class="btn btn-ghost btn-sm fl-sign__clear" type="button" data-sign-clear hidden><i class="bi bi-arrow-counterclockwise"></i><span>Clear</span></button>
    <input type="hidden" name="sign_signature" value="{{ old('sign_signature', $signature) }}" data-required="Please sign: draw your signature or choose “Type”.">
    @error('sign_signature')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
  </div>
  <input type="hidden" name="sign_language" value="{{ $language }}">
</div>
