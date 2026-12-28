@props(['entries', 'person' => false])
{{-- What people did on the website (App\Models\UserActivity). $person: with a column for who did it. Only super admins see IP addresses. --}}
@php $isSuper = auth('admin')->user()->isSuper(); @endphp
<div class="table-wrap"><table class="table table--log">
  <thead><tr><th>When</th>@if ($person)<th>Who</th>@endif<th>What</th>@if ($isSuper)<th>IP address</th>@endif</tr></thead>
  <tbody>
    @foreach ($entries as $entry)
      <tr>
        <td class="nowrap"><time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('j M Y, g:i a') }}</time></td>
        @if ($person)<td><div class="t-title"><x-avatar :user="$entry->user" size="sm" /><div><strong><a href="{{ route('admin.users.show', [$entry->user, 'tab' => 'history']) }}">{{ $entry->user->display_name }}</a></strong><span>{{ ucfirst($entry->user->role) }}</span></div></div></td>@endif
        <td><div class="adm-what"><i @class(['bi', $entry->icon, 'is-bad' => $entry->action === 'account.login_failed'])></i>@if ($entry->url)<a href="{{ $entry->url }}">{{ $entry->description }}</a>@else<span>{{ $entry->description }}</span>@endif</div></td>
        @if ($isSuper)<td class="nowrap text-muted">{{ $entry->ip_address ?? '—' }}</td>@endif
      </tr>
    @endforeach
  </tbody>
</table></div>
