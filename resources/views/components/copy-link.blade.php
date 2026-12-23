@props(['url', 'label'])
<div class="fl-copy">
  <label class="label" for="copy{{ md5($url) }}">{{ $label }}</label>
  <div class="fl-copy__row"><input class="input" id="copy{{ md5($url) }}" value="{{ $url }}" readonly><button class="btn btn-outline btn-sm" type="button" data-copy="{{ $url }}"><i class="bi bi-link-45deg"></i><span>Copy</span></button></div>
</div>
