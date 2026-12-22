@extends('layouts.app')
@section('title', 'Notifications')
@php $hasUnread = auth()->user()->unreadNotifications()->exists(); @endphp
@section('content')
<section class="fl-wrap">
  <div class="container narrow">
    @if (session('status'))<x-note class="mb-6">{{ session('status') }}</x-note>@endif
    <div class="fl-page-head">
      <div><h1>Notifications</h1><p>Updates on your projects, proposals, contracts and messages. Notifications are deleted after {{ config('marketplace.notifications_keep_days') }} days.</p></div>
      @if ($hasUnread)
        <form method="POST" action="{{ route('notifications.read') }}">@csrf
          <button class="btn btn-outline btn-sm" type="submit"><i class="bi bi-check2-all"></i>Mark all as read</button>
        </form>
      @endif
    </div>
    <div class="card card--flush">
      @forelse ($notifications as $notification)
        @php $n = $notification->data; @endphp
        <div class="fl-notif {{ $notification->read_at ? '' : 'is-unread' }}">
          <span class="icon-box {{ ($n['green'] ?? false) ? 'icon-box--green' : '' }}"><i class="bi {{ $n['icon'] ?? 'bi-bell' }}"></i></span>
          <div class="break-anywhere">
            <p>@if (! empty($n['actor']))<strong>{{ $n['actor'] }}</strong> @endif{{ $n['text'] ?? '' }}@unless ($notification->read_at)<span class="sr-only"> (new)</span>@endunless</p>
            <small><time datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->created_at->format('j M Y, g:i A') }}">{{ $notification->created_at->diffForHumans() }}</time></small>
          </div>
          @if (! empty($n['url']))
            <a class="btn btn-soft btn-sm" href="{{ route('notifications.open', $notification->id) }}">{{ $n['action'] ?? 'View' }}</a>
          @endif
        </div>
      @empty
        <x-empty icon="bi-bell" title="No notifications yet" text="We will let you know here when there is news about your projects, proposals, contracts or messages." />
      @endforelse
    </div>
    {{ $notifications->links() }}
  </div>
</section>
@endsection
