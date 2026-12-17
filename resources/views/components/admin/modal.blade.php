@props(['id', 'title', 'action' => '', 'method' => 'POST', 'submit' => 'Save', 'danger' => false])
{{-- A dialog with one form. A button with data-modal-open="id" and data-fill='{"_action": url, "field": value}' opens and fills it (admin.js). --}}
<div class="modal" id="{{ $id }}" hidden role="dialog" aria-modal="true" aria-labelledby="{{ $id }}Title">
  <div class="modal__box">
    <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <h2 id="{{ $id }}Title">{{ $title }}</h2>
    <form class="form-stack" method="post" action="{{ $action }}" data-once>
      @csrf @if ($method !== 'POST') @method($method) @endif
      <input type="hidden" name="_modal" value="{{ $id }}"><input type="hidden" name="_action" value="{{ $action }}">
      @if ($errors->any() && old('_modal') === $id)<div class="adm-alert adm-alert--bad" role="alert"><i class="bi bi-exclamation-triangle-fill"></i>{{ $errors->first() }}</div>@endif
      {{ $slot }}
      <div class="form-actions"><button class="btn btn-ghost" type="button" data-modal-close>Cancel</button><button @class(['btn', 'btn-primary' => ! $danger, 'btn-danger' => $danger]) type="submit">{{ $submit }}</button></div>
    </form>
  </div>
</div>
