@props(['name', 'title', 'text', 'label'])
{{-- One picture of a document. identity.js makes it smaller and shows it in the box. --}}
<div class="field" {{ $attributes }}>
  <label class="fl-drop kyc-up"><i class="bi bi-camera"></i><strong>{{ $title }}</strong><span>{{ $text }}</span>
    <img alt="" hidden><span class="kyc-up__change" hidden>Choose another photo</span>
    <input class="sr-only" type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" required data-name="{{ $label }}" data-picture></label>
</div>
