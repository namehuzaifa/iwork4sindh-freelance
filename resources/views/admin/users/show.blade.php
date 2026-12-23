@extends('layouts.admin')
@section('title', $user->display_name)
@section('subtitle', ucfirst($user->role).' account · joined '.$user->created_at->format('j M Y'))
@section('crumb', 'Users')
@section('crumb-url', route('admin.users.index'))
@php
  $freelancer = $user->freelancerProfile;
  $client = $user->clientProfile;
@endphp
@section('actions')
  @if ($user->hasProfile() && ! $user->isSuspended() && $user->email_verified_at)<a class="btn btn-outline btn-sm" href="{{ $user->profile_url }}" target="_blank" rel="noopener"><i class="bi bi-eye"></i>Public profile</a>@endif
  @unless ($user->email_verified_at)<form method="post" action="{{ route('admin.users.verify-email', $user) }}" data-confirm="Mark this email as verified? Only do this if you know the address belongs to this person.">@csrf<button class="btn btn-outline btn-sm" type="submit"><i class="bi bi-envelope-check"></i>Mark email as verified</button></form>@endunless
  @if ($user->isSuspended())
    <form method="post" action="{{ route('admin.users.reactivate', $user) }}" data-confirm="Make this account active again?">@csrf<button class="btn btn-green btn-sm" type="submit"><i class="bi bi-check-circle"></i>Reactivate</button></form>
  @else
    <button class="btn btn-danger btn-sm" type="button" data-modal-open="suspend"><i class="bi bi-slash-circle"></i>Suspend</button>
  @endif
@endsection
@section('content')
@if ($user->isSuspended())<div class="adm-alert adm-alert--bad"><i class="bi bi-slash-circle"></i><div>Suspended on {{ $user->suspended_at?->format('j M Y, g:i a') }}. Reason: {{ $user->suspended_reason }}</div></div>@endif
<div class="adm-cols">
  <div class="stack">
    <div class="card">
      <div class="row-between mb-6"><div class="row"><x-avatar :user="$user" size="lg" /><div><h2 class="card-title mb-0">{{ $user->full_name }}</h2><span class="text-muted">{{ $freelancer?->title ?? $client?->industry }}</span></div></div><x-admin.status :user="$user" /></div>
      <dl class="adm-dl">
        <dt>Email</dt><dd>{{ $user->email }} @if ($user->email_verified_at)<span class="badge badge-green">Verified</span>@else<span class="badge badge-warning">Not verified</span>@endif</dd>
        <dt>Phone</dt><dd>{{ $user->phone ?: '—' }}</dd>
        <dt>Location</dt><dd>{{ $user->location ?: '—' }}</dd>
        <dt>Logs in with</dt><dd>{{ implode(' and ', array_filter([$user->password ? 'Password' : null, $user->google_id ? 'Google' : null])) }}</dd>
        <dt>Last login</dt><dd>{{ $user->last_login_at?->format('j M Y, g:i a') ?? 'Never' }}</dd>
        <dt>Last online</dt><dd>{{ $user->last_seen_at?->diffForHumans() ?? 'Never' }}</dd>
        <dt>Email updates</dt><dd>{{ $user->marketing_opt_in ? 'Agreed' : 'Not agreed' }}</dd>
        @php [$rating, $reviewCount] = $user->ratingSummary(); @endphp
        <dt>Reports</dt><dd>@if ($reportsAgainst || $reportsBy)<a href="{{ route('admin.reports.index', ['user' => $user->id]) }}">{{ $reportsAgainst }} against, {{ $reportsBy }} sent</a>@else None @endif</dd>
        <dt>Contracts</dt><dd>@if ($contracts->total)<a href="{{ route('admin.contracts.index', ['user' => $user->id]) }}">{{ number_format($contracts->total) }} in all, {{ number_format($contracts->active) }} in progress</a>@else None @endif</dd>
        <dt>Rating</dt><dd>@if ($reviewCount)<x-stars :rating="$rating" /> {{ number_format($rating, 1) }} from {{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}@else No reviews @endif</dd>
      </dl>
    </div>
    @if ($freelancer)
      <div class="card"><h2 class="card-title">Freelancer profile</h2>
        <dl class="adm-dl">
          <dt>Category</dt><dd>{{ $freelancer->category?->name ?? '—' }}</dd>
          <dt>Level</dt><dd>{{ $freelancer->level_label }}</dd>
          <dt>Hourly rate</dt><dd>{{ \App\Support\Money::format($freelancer->hourly_rate, $freelancer->rate_currency) }}/hr</dd>
          <dt>Availability</dt><dd>{{ $freelancer->availability_label }}</dd>
          <dt>Visibility</dt><dd>{{ $freelancer->visibility_label }}</dd>
          <dt>Profile strength</dt><dd>{{ $freelancer->strength }}%</dd>
          <dt>Skills</dt><dd>@foreach ($freelancer->skills as $skill)<span class="chip chip--sm">{{ $skill->name }}</span> @endforeach</dd>
          <dt>Languages</dt><dd>{{ $freelancer->languages->map(fn ($l) => "{$l->name} ({$l->level})")->implode(', ') ?: '—' }}</dd>
          <dt>Work history</dt><dd>@forelse ($freelancer->experiences as $item)<div>{{ $item->title }} — {{ $item->company }} <span class="text-muted">{{ $item->summary }}</span>@if ($item->description)<x-rich class="rich--sm rich--muted" :value="$item->description" />@endif</div>@empty — @endforelse</dd>
          <dt>Education</dt><dd>@forelse ($freelancer->educations as $item)<div>{{ $item->heading }} <span class="text-muted">{{ $item->summary }}</span>@if ($item->description)<x-rich class="rich--sm rich--muted" :value="$item->description" />@endif</div>@empty — @endforelse</dd>
          <dt>Certificates</dt><dd>@forelse ($freelancer->certifications as $item)<div>{{ $item->name }} @if ($item->file_path)<a href="{{ route('certificates.show', $item) }}" target="_blank" rel="noopener">Open file</a>@endif</div>@empty — @endforelse</dd>
          <dt>Portfolio</dt><dd>@forelse ($freelancer->portfolioItems as $item)<div>@if ($user->isSuspended() || ! $user->email_verified_at){{ $item->title }}@else<a href="{{ route('freelancers.portfolio', [$user->slug, $item->id]) }}" target="_blank" rel="noopener">{{ $item->title }}</a>@endif</div>@empty — @endforelse</dd>
          <dt>Introduction video</dt><dd>@if ($freelancer->video_id)<a href="{{ \App\Support\YouTube::address($freelancer->video_id) }}" target="_blank" rel="noopener">Open on YouTube</a>@else — @endif</dd>
          <dt>Linked accounts</dt><dd>@forelse ($freelancer->links ?? [] as $site => $link)<div><a href="{{ $link }}" target="_blank" rel="noopener noreferrer nofollow">{{ config("marketplace.linked_accounts.{$site}.0", $site) }}</a></div>@empty — @endforelse</dd>
          <dt>Overview</dt><dd><x-rich :value="$freelancer->overview" /></dd>
        </dl>
      </div>
    @elseif ($client)
      <div class="card"><h2 class="card-title">Client profile</h2>
        <dl class="adm-dl">
          <dt>Name</dt><dd>{{ $client->display_name }}</dd>
          <dt>Type</dt><dd>{{ ucfirst($client->account_type) }}</dd>
          <dt>Projects</dt><dd>@if ($user->projects_count)<a href="{{ route('admin.projects.index', ['client' => $user->id]) }}">{{ $user->projects_count }} {{ Str::plural('project', $user->projects_count) }}</a>@else None yet @endif</dd>
          <dt>Industry</dt><dd>{{ $client->industry ?: '—' }}</dd>
          <dt>Size</dt><dd>{{ $client->company_size ?: '—' }}</dd>
          <dt>Website</dt><dd>@if ($client->website)<a href="{{ $client->website }}" target="_blank" rel="noopener noreferrer nofollow">{{ $client->website }}</a>@else — @endif</dd>
          <dt>Contact person</dt><dd>{{ implode(', ', array_filter([$client->contact_name, $client->contact_role])) ?: '—' }}</dd>
          <dt>About</dt><dd>@if ($client->about)<x-rich :value="$client->about" />@else—@endif</dd>
        </dl>
      </div>
    @endif
  </div>
  <aside class="card"><h2 class="card-title tag-title">Admin history</h2>
    @if ($history->isEmpty())<p class="text-muted mb-0">No admin has changed this account.</p>@else
      <ul class="adm-log">@foreach ($history as $entry)<li>{{ $entry->description }}<small>{{ $entry->admin?->name ?? 'Deleted admin' }} · {{ $entry->created_at->format('j M Y, g:i a') }}</small></li>@endforeach</ul>
    @endif
  </aside>
</div>
<x-admin.modal id="suspend" title="Suspend this account" :action="route('admin.users.suspend', $user)" submit="Suspend account" danger>
  <p class="text-muted mb-0">{{ $user->full_name }} will be logged out and the public profile will be hidden. You can reactivate the account at any time.</p>
  <div class="field"><label class="label" for="reason">Reason (only admins see this) <span class="req">*</span></label><textarea class="textarea" id="reason" name="reason" rows="3" minlength="5" maxlength="500" required></textarea></div>
</x-admin.modal>
@endsection
