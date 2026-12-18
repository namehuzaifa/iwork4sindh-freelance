@props(['id', 'name' => 'files[]', 'multiple' => true, 'title' => 'Select files'])
{{-- A file picker for a normal form; the chosen names appear below it. Behaviour: [data-file-names] in app.js --}}
@php $limits = config('marketplace.limits'); @endphp
<label class="fl-drop"><i class="bi bi-cloud-arrow-up"></i><strong>{{ $title }}</strong><span>{{ $multiple ? "Up to {$limits['files']} files, {$limits['files_mb']} MB together." : "Up to {$limits['files_mb']} MB." }} PDF, Office, text, image or ZIP.</span>
  <input type="file" class="sr-only" id="{{ $id }}" name="{{ $name }}" @if ($multiple) multiple @endif accept=".{{ implode(',.', \App\Models\ProjectAttachment::EXTENSIONS) }}" data-file-names="{{ $id }}Names"></label>
<p class="help mb-0" id="{{ $id }}Names" aria-live="polite" hidden></p>
