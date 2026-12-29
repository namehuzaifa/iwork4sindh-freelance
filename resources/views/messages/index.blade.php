@extends('layouts.app')
@section('title', 'Messages')
@section('content')
<section class="fl-wrap" style="padding-block:var(--s-6)">
  <div class="container">
    @if ($list->isEmpty())
      <div class="fl-page-head"><div><h1>Messages</h1><p>Talk to the people you work with.</p></div></div>
      <div class="card">
        <x-empty icon="bi-chat-dots" title="No conversations yet" :text="$me->isClient() ? 'A chat opens when you accept a freelancer’s bid.' : 'A chat opens when a client accepts your bid.'">
          <a class="btn btn-outline btn-sm" href="{{ route($me->isClient() ? 'find-talent' : 'find-work') }}">{{ $me->isClient() ? 'Find talent' : 'Find work' }}</a>
        </x-empty>
      </div>
    @else
      @php
        $contract = $current->contract;
        $chat = [
            'id' => $current->id,
            'me' => $me->id,
            'messages' => $messages->values(),
            'store' => route('messages.store', $current->id),
            'updates' => route('messages.updates', $current->id),
            'pusher' => $pusher,
            'auth' => url('broadcasting/auth'),
            'read' => $thread,
            'open' => $open,
        ];
      @endphp
      <h1 class="sr-only">Messages</h1>
      <div class="fl-chat {{ $thread ? 'is-thread' : '' }}" id="chat">
        <div class="fl-chat__list">
          <div class="fl-chat__search"><div class="input-icon"><i class="bi bi-search"></i><input class="input" type="search" id="convSearch" placeholder="Search messages" aria-label="Search messages"></div></div>
          <nav class="fl-chat__convs" id="convs" aria-label="Conversations">
            @foreach ($list as $item)
              <a class="fl-conv {{ $item['id'] === $current->id ? 'is-active' : '' }} {{ $item['unread'] ? 'is-unread' : '' }}" href="{{ $item['url'] }}" data-id="{{ $item['id'] }}" @if ($item['id'] === $current->id) aria-current="page" @endif>
                <span class="fl-conv__ava"><x-avatar :user="$item['other']" /><span class="fl-online" data-online @unless ($item['online']) hidden @endunless title="Online now"></span></span>
                <div class="fl-conv__body">
                  <div class="fl-conv__top"><strong>{{ $item['name'] }}</strong><time data-time>{{ $item['time'] }}</time></div>
                  <small>{{ $item['project'] }}</small>
                  <p data-snippet>{{ $item['snippet'] }}</p>
                </div>
                @if ($item['unread'])<span class="fl-conv__unread"><span class="sr-only">{{ $item['unread'] }} unread</span></span>@endif
              </a>
            @endforeach
            <p class="help" id="convNone" style="padding:var(--s-4)" hidden>No conversations match your search.</p>
          </nav>
        </div>

        <div class="fl-chat__main">
          <div class="fl-chat__head">
            <a class="btn btn-ghost btn-sm btn-icon fl-chat__back" href="{{ route('messages') }}" id="back" aria-label="Back to conversations"><i class="bi bi-arrow-left"></i></a>
            <span class="fl-conv__ava"><x-avatar :user="$other" /><span class="fl-online" data-online-head @unless ($presence['online']) hidden @endunless></span></span>
            <div class="fl-chat__who"><strong>{{ $other->display_name }}</strong><small><span id="presence" @class(['fl-presence', 'is-online' => $presence['online']])>{{ $presence['label'] }}</span>@if ($other->location) · {{ $other->location }}@endif</small></div>
            <div class="row"><a class="btn btn-outline btn-sm" href="{{ $other->profile_url }}">View profile</a></div>
          </div>
          <div class="fl-chat__msgs" id="msgs" aria-live="polite"></div>
          @php
            $deletes = $current->purged_at ? null : $current->deletesOn();
            $daysLeft = $deletes ? max(0, (int) ceil(now()->diffInDays($deletes, false))) : null;
          @endphp
          <div @class(['fl-chat__closed', 'is-warn' => $deletes]) id="chatClosed" @if ($open) hidden @endif role="status">
            <i class="bi {{ $deletes ? 'bi-clock-history' : 'bi-lock' }}" aria-hidden="true"></i>
            <div><strong>Chat closed</strong>@if ($deletes) <span class="fl-chat__days">· messages deleted in {{ $daysLeft }} {{ Str::plural('day', $daysLeft) }}</span>@endif
              <p class="mb-0" data-closed-text>{{ $closedText }}</p>
              <div class="row mt-2" style="flex-wrap:wrap;gap:4px 16px">
                @if ($contract)<a class="link-arrow" href="{{ route('contracts.show', [$contract->id, 'tab' => 'files']) }}">Workspace files <i class="bi bi-arrow-right"></i></a>@endif
                @if ($me->isClient())<a class="link-arrow" href="{{ $other->profile_url }}">Invite {{ $other->first_name }} to a new project <i class="bi bi-arrow-right"></i></a>@endif
              </div>
            </div>
          </div>
          @if ($open)
          <form class="fl-chat__compose" id="compose" onsubmit="return false">
            @if ($contract?->isActive())
              <label class="btn btn-ghost btn-icon" title="Attach a file" aria-label="Attach a file"><i class="bi bi-paperclip"></i><input type="file" class="sr-only" name="file" id="msgFile" accept="{{ collect(App\Models\ContractFile::EXTENSIONS)->map(fn ($e) => '.'.$e)->implode(',') }}"></label>
            @endif
            <label class="sr-only" for="msgIn">Message</label>
            <div class="fl-chat__input">
              <span class="fl-chat__attached" id="msgFileName" hidden></span>
              <textarea id="msgIn" name="body" rows="1" maxlength="5000" placeholder="Write a message…"></textarea>
            </div>
            <button class="btn btn-primary btn-icon" type="submit" aria-label="Send"><i class="bi bi-send-fill"></i></button>
          </form>
          @endif
        </div>

        <aside class="fl-chat__side">
          <h3>Project</h3>
          <div class="card" style="padding:var(--s-4)">
            <strong style="font-size:var(--fs-sm);color:var(--gray-900)">{{ $current->project->title }}</strong>
            @if ($contract)
              <div class="mt-4"><span class="fl-status fl-status--{{ $contract->status_class }}">{{ $contract->status_label }}</span></div>
              <a class="link-arrow mt-4" href="{{ route('contracts.show', $contract->id) }}">Open workspace <i class="bi bi-arrow-right"></i></a>
            @elseif ($offer)
              <div class="mt-4"><span class="fl-status fl-status--{{ $offer->status_class }}">Offer: {{ $offer->status_label }}</span></div>
              <a class="link-arrow mt-4" href="{{ route('offers.show', $offer) }}">View offer <i class="bi bi-arrow-right"></i></a>
            @endif
          </div>
          <h3>Safety</h3>
          <p class="help">Keep all communication on {{ site('name') }}. Never share passwords, OTP codes or bank details in chat.</p>
        </aside>
      </div>
      <template id="otherAvatar"><x-avatar :user="$other" size="sm" /></template>
      <script nonce="{{ csp_nonce() }}">window.CHAT = @json($chat);</script>
    @endif
  </div>
</section>
@endsection

@push('scripts')
  @if ($list->isNotEmpty())
    @if ($pusher)<script src="{{ asset_v('vendor/pusher/pusher.min.js') }}"></script>@endif
    <script src="{{ asset_v('js/messages.js') }}"></script>
  @endif
@endpush
