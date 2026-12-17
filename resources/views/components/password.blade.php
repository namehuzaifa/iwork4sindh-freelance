@props(['id', 'name' => 'password', 'autocomplete' => 'current-password', 'required' => true])
<div class="pw"><input class="input" id="{{ $id }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}" maxlength="72" @required($required) {{ $attributes }}><button type="button" data-pw-toggle aria-label="Show password"><i class="bi bi-eye"></i></button></div>
