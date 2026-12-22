@extends('layouts.admin')
@section('title', 'Notifications')
@section('subtitle', 'New reports and contact messages. Notifications are deleted after '.config('marketplace.notifications_keep_days').' days.')
@section('actions')
  @if (auth('admin')->user()->unreadNotifications()->exists())
    <form method="post" action="{{ route('admin.notifications.read') }}">@csrf<button class="btn btn-outline btn-sm" type="submit"><i class="bi bi-check2-all"></i>Mark all as read</button></form>
  @endif
@endsection
@section('content')
<div class="card card--flush">
  @forelse ($notifications as $notification)
    @php $n = $notification->data; @endphp
    <div class="fl-notif {{ $notification->read_at ? '' : 'is-unread' }}">
      <span class="icon-box"><i class="bi {{ $n['icon'] ?? 'bi-bell' }}"></i></span>
      <div class="break-anywhere">
        <p>@if (! empty($n['actor']))<strong>{{ $n['actor'] }}</strong> @endif{{ $n['text'] ?? '' }}@unless ($notification->read_at)<span class="sr-only"> (new)</span>@endunless</p>
        <small><time datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->created_at->format('j M Y, g:i A') }}">{{ $notification->created_at->diffForHumans() }}</time></small>
      </div>
      <a class="btn btn-soft btn-sm" href="{{ route('admin.notifications.open', $notification->id) }}">{{ $n['action'] ?? 'View' }}</a>
    </div>
  @empty
    <x-empty icon="bi-bell" title="No notifications" text="You will be told here when someone reports a problem on a contract or sends a message from the contact page." />
  @endforelse
</div>
{{ $notifications->links() }}
@endsection
