@props(['title', 'note' => null, 'wide' => false])
<fieldset @class(['filter-group', 'filter-group--wide' => $wide])><legend>{{ $title }}@if ($note) <span class="help">{{ $note }}</span>@endif</legend>{{ $slot }}</fieldset>
