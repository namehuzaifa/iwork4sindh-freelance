<div class="table-wrap"><table class="table">
  <thead><tr><th>Project</th><th>Hired freelancer</th><th>Status</th><th class="num">Budget</th><th class="num">Bids</th><th>Posted</th></tr></thead>
  <tbody>
    @foreach ($projects as $project)
      <tr>
        <td><div class="t-title"><div><strong><a href="{{ route('admin.projects.show', $project) }}">{{ $project->title }}</a></strong><span>@if ($withClient){{ $project->client->display_name }} · @endif{{ $project->category->name }}</span></div></div></td>
        <td>@if ($hired = $project->contract)<div class="t-title"><x-avatar :user="$hired->freelancer" size="sm" /><div><strong><a href="{{ route('admin.users.show', $hired->freelancer) }}">{{ $hired->freelancer->full_name }}</a></strong><span><a href="{{ route('admin.contracts.show', $hired) }}">{{ $hired->amount_label }} · {{ Str::lower($hired->status_label) }}</a></span></div></div>@else<span class="adm-none">Nobody yet</span>@endif</td>
        <td class="nowrap"><x-admin.project-status :project="$project" /></td>
        <td class="num nowrap">{{ $project->budget_label }}</td>
        <td class="num"><b>{{ number_format($project->proposals_count) }}</b></td>
        <td class="nowrap">{{ $project->created_at->format('j M Y') }}</td>
      </tr>
    @endforeach
  </tbody>
</table></div>
