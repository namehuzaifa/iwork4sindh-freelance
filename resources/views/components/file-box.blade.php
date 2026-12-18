@props(['id', 'files' => [], 'note' => ''])
{{-- Attachments with drag and drop. The files are sent by FL.fileBox (app.js) together with the form. --}}
@php
  $limits = config('marketplace.limits');
  $extensions = \App\Models\ProjectAttachment::EXTENSIONS;
@endphp
<div data-file-box data-max-files="{{ $limits['files'] }}" data-max-mb="{{ $limits['files_mb'] }}" data-extensions="{{ implode(',', $extensions) }}">
  <div class="fl-files" id="{{ $id }}Files" data-file-list>
    @foreach ($files as $file)
      <div class="fl-file" data-existing="{{ $file->id }}"><i class="bi {{ $file->icon }}"></i><div class="break-anywhere"><strong>{{ $file->name }}</strong><small>{{ $file->size_label }}</small></div><button class="btn btn-ghost btn-sm" type="button" data-remove-file aria-label="Remove {{ $file->name }}"><i class="bi bi-trash3"></i></button></div>
    @endforeach
  </div>
  <label class="fl-drop" id="{{ $id }}Drop" data-file-drop><i class="bi bi-cloud-arrow-up"></i><strong>Drag &amp; drop or click to upload</strong><span>Up to {{ $limits['files'] }} files, {{ $limits['files_mb'] }} MB together. {{ $note }}</span><input type="file" class="sr-only" id="{{ $id }}FileInput" multiple accept="{{ collect($extensions)->map(fn ($e) => ".{$e}")->implode(',') }}"></label>
  <span class="help text-danger" id="{{ $id }}FileError" data-file-error role="alert"></span>
</div>
