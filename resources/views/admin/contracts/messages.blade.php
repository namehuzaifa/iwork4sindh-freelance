@extends('layouts.admin')
@section('title', 'Messages')
@section('subtitle', $contract->title.' · '.$contract->client->display_name.' and '.$contract->freelancer->full_name)
@section('crumb', 'Contract #'.$contract->id)
@section('crumb-url', route('admin.contracts.show', $contract))
@section('content')
<div class="adm-alert"><i class="bi bi-shield-lock"></i><div>A private conversation. Your reading is recorded in the activity log. Use it only to settle a problem reported to support.</div></div>
<div class="card">
  @forelse ($messages as $message)
    @if ($message->isNote())
      <div class="adm-chat adm-chat--note"><i class="bi bi-flag"></i><span class="pre-line">{{ $message->body }}</span><time>{{ $message->created_at->format('j M Y, g:i a') }}</time></div>
    @else
      <div @class(['adm-chat', 'adm-chat--client' => $message->user_id === $contract->client_id])>
        <strong>{{ $message->sender?->display_name ?? 'Deleted user' }}<time>{{ $message->created_at->format('j M Y, g:i a') }}</time></strong>
        @if ($message->body)<p class="pre-line mb-0">{{ $message->body }}</p>@endif
        @if ($message->file)<p class="mb-0"><i class="bi {{ $message->file->icon }}"></i> <a href="{{ $message->file->url }}">{{ $message->file->name }}</a> <span class="text-muted">{{ $message->file->size_label }}</span></p>@endif
      </div>
    @endif
  @empty
    <p class="text-muted mb-0">No messages yet.</p>
  @endforelse
</div>
@endsection
