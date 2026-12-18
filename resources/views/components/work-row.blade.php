@props(['project', 'status', 'tone' => 'draft', 'href' => null])
{{-- A project in a list of proposals, offers or invitations. Slots: meta (after the status), actions (buttons). --}}
<div class="fl-row">
  <div class="break-anywhere"><h3><a href="{{ $href ?? route('projects.show', $project) }}">{{ $project->title }}</a></h3>
    <div class="fl-row__meta"><span class="fl-status fl-status--{{ $tone }}">{{ $status }}</span><span class="fl-mini"><x-avatar :user="$project->client" size="sm" />{{ $project->client->display_name }} · {{ $project->client->country_name }}</span>{{ $meta ?? '' }}</div>
    {{ $slot }}
  </div>
  <div class="fl-row__actions">{{ $actions ?? '' }}</div>
</div>
