@extends('layouts.admin')
@section('title', $message->subject)
@section('subtitle', 'Received '.$message->created_at->format('j M Y, g:i a'))
@section('crumb', 'Messages')
@section('crumb-url', route('admin.messages.index'))
@php $resolved = $message->status === 'resolved'; @endphp
@section('actions')
  <a class="btn btn-outline btn-sm" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}"><i class="bi bi-reply"></i>Reply by email</a>
  <form method="post" action="{{ route('admin.messages.update', $message) }}">@csrf @method('PUT')<input type="hidden" name="status" value="{{ $resolved ? 'read' : 'resolved' }}"><button class="btn {{ $resolved ? 'btn-soft' : 'btn-green' }} btn-sm" type="submit"><i class="bi {{ $resolved ? 'bi-arrow-counterclockwise' : 'bi-check-lg' }}"></i>{{ $resolved ? 'Open again' : 'Mark as resolved' }}</button></form>
@endsection
@section('content')
<div class="adm-cols">
  <div class="card"><p class="pre-line mb-0">{{ $message->message }}</p></div>
  <aside class="card"><h2 class="card-title tag-title">Sender</h2>
    <dl class="adm-dl" style="grid-template-columns:80px minmax(0,1fr)">
      <dt>Name</dt><dd>{{ $message->name }}</dd><dt>Email</dt><dd>{{ $message->email }}</dd>
      <dt>Account</dt><dd>@if ($message->user)<a href="{{ route('admin.users.show', $message->user) }}">{{ $message->user->display_name }}</a>@else Not logged in @endif</dd>
      @if ($resolved)<dt>Resolved</dt><dd>{{ $message->handler?->name }}, {{ $message->handled_at?->format('j M Y') }}</dd>@endif
    </dl>
  </aside>
</div>
@endsection
