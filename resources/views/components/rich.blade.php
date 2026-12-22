@props(['value' => null])
{{-- Text from the editor, or plain text saved before it, as safe HTML. See App\Support\RichText. --}}
<div {{ $attributes->class('rich break-anywhere') }}>{{ \App\Support\RichText::html($value) }}</div>
