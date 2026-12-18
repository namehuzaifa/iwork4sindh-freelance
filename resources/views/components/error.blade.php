@props(['for', 'bag' => 'default'])
@error($for, $bag)<span class="help text-danger" id="{{ str_replace('.', '-', $for) }}-error" role="alert">{{ $message }}</span>@enderror
