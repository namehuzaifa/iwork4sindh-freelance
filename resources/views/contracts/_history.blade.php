{{-- A milestone's back and forth: the newest step with what to do about it, then the earlier steps, newest first. --}}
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
  $steps = $milestone->updates->reverse()->values();
  // Open: someone still has to answer the newest step
  $open = $active && in_array($milestone->status, ['submitted', 'changes'], true);
@endphp
<div class="fl-mh-list">
  @foreach ($steps as $u)
    @if ($loop->index === 1)<details class="fl-mh-more"><summary>Earlier history ({{ $steps->count() - 1 }})</summary>@endif
    <div @class(['fl-mh', "fl-mh--{$u->type}", 'is-open' => $open && $loop->first])>
      <div class="fl-mh__head"><i class="bi {{ $icons[$u->type] ?? 'bi-dot' }}"></i><span>{{ $label($u) }}</span><time datetime="{{ $u->created_at->toIso8601String() }}">{{ $u->created_at->format('j M Y, g:i A') }}</time></div>
      @if ($u->note)<x-rich class="rich--sm" :value="$u->note" />@endif
      @include('contracts._files', ['files' => $u->files])
      @if ($open && $loop->first)
        @if ($milestone->status === 'submitted' && $isClient)
          <div class="fl-mh__actions">
            <form method="post" action="{{ route('milestones.approve', [$contract->id, $milestone->id]) }}" data-confirm="Approve “{{ $milestone->title }}”?{{ $isLast ? '' : ' The next milestone starts.' }}" data-once>@csrf<button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check2"></i>Approve</button></form>
            <button class="btn btn-outline btn-sm" type="button" data-modal-open="changesModal"><i class="bi bi-arrow-repeat"></i>Request changes</button>
          </div>
        @elseif ($milestone->status === 'changes' && ! $isClient)
          <div class="fl-mh__actions">
            <button class="btn btn-primary btn-sm" type="button" data-modal-open="submitModal"><i class="bi bi-upload"></i>Submit revised work</button>
            <a class="btn btn-outline btn-sm" href="{{ route('messages.show', $conversation->id) }}"><i class="bi bi-chat-dots"></i>Ask {{ $client->display_name }}</a>
          </div>
        @else
          <p class="help mt-4 mb-0">{{ $isClient ? "Waiting for {$f->first_name} to send the revised work. You will be told when it arrives." : "Waiting for {$client->display_name} to approve it or ask for changes. You will be told." }}</p>
        @endif
      @endif
    </div>
    @if ($loop->last && $loop->count > 1)</details>@endif
  @endforeach
</div>
