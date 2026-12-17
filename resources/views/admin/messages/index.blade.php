@extends('layouts.admin')
@section('title', 'Messages')
@section('subtitle', 'Sent from the contact page.')
@section('content')
<div class="card card--flush">
  <nav class="adm-tabs" aria-label="Message status">
    <a href="{{ route('admin.messages.index') }}" @class(['is-active' => ! $status])>All <b>{{ $counts->sum() }}</b></a>
    @foreach (\App\Models\ContactMessage::STATUSES as $value => $label)<a href="{{ route('admin.messages.index', ['status' => $value]) }}" @class(['is-active' => $status === $value])>{{ $label }} <b>{{ $counts[$value] ?? 0 }}</b></a>@endforeach
  </nav>
  <form class="adm-filters">@if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif<input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search messages" aria-label="Search messages"><button class="btn btn-primary btn-sm" type="submit">Search</button></form>
  @if ($messages->isEmpty())
    <x-empty icon="bi-envelope-open" title="No messages here" text="Messages from the contact page will appear here." />
  @else
    <div class="table-wrap"><table class="table">
      <thead><tr><th>From</th><th>Subject</th><th>Status</th><th>Received</th><th><span class="sr-only">Open</span></th></tr></thead>
      <tbody>
        @foreach ($messages as $message)
          <tr>
            <td><div class="t-title"><div><strong>{{ $message->name }}</strong><span>{{ $message->email }}</span></div></div></td>
            <td>@if ($message->status === 'new')<strong>{{ $message->subject }}</strong>@else{{ $message->subject }}@endif</td>
            <td><span class="fl-status fl-status--{{ ['new' => 'progress', 'read' => 'review', 'resolved' => 'open'][$message->status] }}">{{ \App\Models\ContactMessage::STATUSES[$message->status] }}</span></td>
            <td class="nowrap">{{ $message->created_at->format('j M Y, g:i a') }}</td>
            <td><div class="adm-actions"><a class="btn btn-soft btn-sm" href="{{ route('admin.messages.show', $message) }}">Open</a></div></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $messages->links() }}
  @endif
</div>
@endsection
