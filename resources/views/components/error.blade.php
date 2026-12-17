@props(['for'])
@error($for)<span class="help text-danger" id="{{ str_replace('.', '-', $for) }}-error" role="alert">{{ $message }}</span>@enderror
