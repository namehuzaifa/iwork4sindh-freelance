@props(['key', 'field', 'form'])
{{-- One field of config/site.php. Names of fields are checked by App\Support\SiteForm. --}}
@php
  [$type, $label, $default] = $field;
  $o = $field[3] ?? [];
  $site = app(\App\Support\Site::class);
  $value = $site->get($key);
  $id = 'set-'.$key;
  $wide = in_array($type, ['textarea', 'rich', 'faq', 'image', 'toggle'], true);
@endphp
<div {{ $attributes->class(['field', 'set__wide' => $wide]) }} data-setting="{{ $key }}">
  @if ($type === 'toggle')
    <input type="hidden" name="{{ $key }}" value="0">
    <label class="switch"><input type="checkbox" name="{{ $key }}" value="1" @checked($value)><i></i><span>{{ $label }}</span></label>
  @elseif ($type === 'faq')
    <span class="label">{{ $label }}</span>
    <div class="set-faq" data-faq>
      <div data-faq-rows>
        @foreach ($value as $row)<x-admin.setting-question :key="$key" :index="$loop->index" :q="$row['q']" :a="$row['a']" />@endforeach
      </div>
      <template><x-admin.setting-question :key="$key" index="0" q="" a="" new /></template>
      <button class="btn btn-outline btn-sm" type="button" data-faq-add><i class="bi bi-plus-lg"></i>Add a question</button>
    </div>
  @elseif ($type === 'image')
    <span class="label" id="{{ $id }}-label">{{ $label }}</span>
    @php $url = $site->image($key); $own = $site->has($key); @endphp
    <div class="set-img" data-image>
      <div @class(['set-img__box', 'is-dark' => ! empty($o['dark'])])><img src="{{ $url }}" alt="" data-original="{{ $o['fallback'] ?? null ? asset_v($o['fallback']) : '' }}" @if (! $url) hidden @endif><span @if ($url) hidden @endif>No picture</span></div>
      <div>
        <div class="row row--tight">
          <label class="btn btn-outline btn-sm"><i class="bi bi-upload"></i>Choose a picture<input class="sr-only" type="file" name="{{ $key }}" accept="image/png,image/jpeg,image/webp" aria-labelledby="{{ $id }}-label"></label>
          @if ($own)<label class="btn btn-ghost btn-sm set-img__remove"><input class="sr-only" type="checkbox" name="remove_{{ $key }}" value="1"><i class="bi bi-trash"></i><span>{{ isset($o['fallback']) ? 'Use the original' : 'Remove' }}</span></label>@endif
        </div>
      </div>
    </div>
  @else
    <label class="label" for="{{ $id }}">{{ $label }}@if (! empty($o['required']))<span class="req">*</span>@endif</label>
    @switch ($type)
      @case ('textarea')
        <textarea @class(['textarea', 'is-code' => ! empty($o['mono'])]) id="{{ $id }}" name="{{ $key }}" rows="{{ $o['rows'] ?? 3 }}" maxlength="{{ $o['max'] ?? 1000 }}" @if (! empty($o['mono'])) spellcheck="false" @endif>{{ $value }}</textarea>
        @break
      @case ('rich')
        <textarea class="textarea" id="{{ $id }}" name="{{ $key }}" rows="{{ $o['rows'] ?? 8 }}" data-editor>{{ $form->richText($key, $o) }}</textarea>
        @break
      @case ('select')
        <select class="select" id="{{ $id }}" name="{{ $key }}">@foreach ($o['choices'] as $choice => $text)<option value="{{ $choice }}" @selected((string) $choice === (string) $value)>{{ $text }}</option>@endforeach</select>
        @break
      @case ('font')
        <select class="select" id="{{ $id }}" name="{{ $key }}" data-font>
          @isset ($o['empty'])<option value="">{{ $o['empty'] }}</option>@endisset
          @foreach (config('site.fonts') as $font => $info)<option value="{{ $font }}" data-css="{{ \App\Support\Theme::url([$font]) }}" @selected($font === $value)>{{ $font }}{{ $font === $default ? ' (original)' : '' }}</option>@endforeach
        </select>
        @break
      @case ('color')
        <div class="set-color" data-color="{{ $key }}" data-default="{{ $default }}">
          <input type="color" value="{{ $value }}" aria-label="{{ $label }}: pick a colour">
          <input class="input" id="{{ $id }}" name="{{ $key }}" value="{{ $value }}" maxlength="7" pattern="#[0-9A-Fa-f]{6}" spellcheck="false" required>
          <button class="btn btn-ghost btn-sm" type="button" data-color-reset>Original</button>
        </div>
        <span class="help" data-color-note aria-live="polite"></span>
        @break
      @case ('number')
        <input class="input" id="{{ $id }}" name="{{ $key }}" type="number" value="{{ $value }}" min="{{ $o['min'] }}" max="{{ $o['max'] }}" step="{{ $o['step'] ?? 1 }}" required>
        @break
      @default
        <input class="input" id="{{ $id }}" name="{{ $key }}" type="{{ $type === 'email' ? 'email' : ($type === 'tel' ? 'tel' : 'text') }}" @if ($type === 'url') inputmode="url" @endif value="{{ $value }}" @unless (isset($o['code'])) maxlength="{{ $o['max'] ?? 255 }}" @endunless @isset ($o['placeholder']) placeholder="{{ $o['placeholder'] }}" @endisset @required(! empty($o['required'])) @if (isset($o['code']) || isset($o['pattern'])) autocomplete="off" spellcheck="false" @endif>
    @endswitch
  @endif
  @isset ($o['help'])<span class="help">{{ $o['help'] }}</span>@endisset
  <x-error :for="$key" />
</div>
