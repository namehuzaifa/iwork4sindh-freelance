{{-- A milestone's back and forth, newest first: submissions with their notes and files, change requests, approval. --}}
@php
  $round = 0;
  $numbers = $milestone->updates->mapWithKeys(fn ($u) => [$u->id => $u->type === 'submitted' ? ++$round : null]);
  $who = fn ($u) => $u->user?->is($me) ? 'you' : ($u->user?->display_name ?? 'a former member');
  $label = fn ($u) => match ($u->type) {
      'submitted' => $numbers[$u->id] > 1 ? 'Revised work (version '.$numbers[$u->id].') sent by '.$who($u) : 'Work sent by '.$who($u),
      'changes' => 'Changes requested by '.$who($u),
      'approved' => 'Approved by '.$who($u),
      default => ucfirst($u->type),
  };
  $icons = ['submitted' => 'bi-upload', 'changes' => 'bi-arrow-repeat', 'approved' => 'bi-check2-circle'];
  [$latest, $earlier] = [$milestone->updates->last(), $milestone->updates->reverse()->slice(1)];
@endphp
<div class="fl-mh-list">
  @foreach ([$latest] as $u)
    <div class="fl-mh fl-mh--{{ $u->type }}">
      <div class="fl-mh__head"><i class="bi {{ $icons[$u->type] ?? 'bi-dot' }}"></i><span>{{ $label($u) }}</span><time datetime="{{ $u->created_at->toIso8601String() }}">{{ $u->created_at->format('j M Y, g:i A') }}</time></div>
      @if ($u->note)<x-rich class="rich--sm" :value="$u->note" />@endif
      @include('contracts._files', ['files' => $u->files])
    </div>
  @endforeach
  @if ($earlier->isNotEmpty())
    <details class="fl-mh-more"><summary>Earlier history ({{ $earlier->count() }})</summary>
      @foreach ($earlier as $u)
        <div class="fl-mh fl-mh--{{ $u->type }}">
          <div class="fl-mh__head"><i class="bi {{ $icons[$u->type] ?? 'bi-dot' }}"></i><span>{{ $label($u) }}</span><time datetime="{{ $u->created_at->toIso8601String() }}">{{ $u->created_at->format('j M Y, g:i A') }}</time></div>
          @if ($u->note)<x-rich class="rich--sm" :value="$u->note" />@endif
          @include('contracts._files', ['files' => $u->files])
        </div>
      @endforeach
    </details>
  @endif
</div>
