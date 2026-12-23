@props(['undertaking'])
{{-- A saved signature (App\Models\Undertaking): the drawing, or the typed name in handwriting --}}
@if ($undertaking->isTyped())
  <span class="fl-sign__typed" dir="auto">{{ $undertaking->name }}</span>
@else
  <svg class="fl-sign__mark" viewBox="0 0 {{ $undertaking::WIDTH }} {{ $undertaking::HEIGHT }}" role="img" aria-label="Signature of {{ $undertaking->name }}"><path d="{{ $undertaking->signature }}"/></svg>
@endif
