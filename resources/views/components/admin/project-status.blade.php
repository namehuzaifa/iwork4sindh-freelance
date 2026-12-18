@props(['project'])
<span class="fl-status fl-status--{{ ['open' => 'open', 'hired' => 'progress', 'closed' => 'done', 'removed' => 'bad'][$project->status] }}">{{ \App\Models\Project::STATUSES[$project->status] }}</span>
@if ($project->is_featured)<span class="fl-feat"><i class="bi bi-lightning-charge-fill"></i>Featured</span>@endif
