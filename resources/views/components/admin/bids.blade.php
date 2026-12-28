@props(['bids', 'freelancer' => true, 'project' => true, 'short' => false])
{{-- short: beside another column, without the time and when it was seen --}}
<div class="table-wrap"><table class="table">
  <thead><tr>@if ($freelancer)<th>Freelancer</th>@endif @if ($project)<th>Project</th>@endif<th class="num">Bid</th><th>Status</th>@unless ($short)<th>Time</th>@endunless @unless ($short)<th>Seen</th>@endunless @unless ($short && $freelancer)<th>Sent</th>@endunless</tr></thead>
  <tbody>
    @foreach ($bids as $bid)
      <tr>
        @if ($freelancer)<td><div class="t-title"><x-avatar :user="$bid->freelancer" size="sm" /><div><strong><a href="{{ route('admin.users.show', $bid->freelancer) }}">{{ $bid->freelancer->full_name }}</a></strong><span>{{ $bid->freelancer->freelancerProfile?->title }}</span></div></div></td>@endif
        @if ($project)<td><div class="t-title"><div><strong><a href="{{ route('admin.projects.show', $bid->project) }}">{{ $bid->project->title }}</a></strong><span>{{ $bid->project->client->display_name }}</span></div></div></td>@endif
        <td class="num nowrap"><b><a href="{{ route('admin.bids.show', $bid) }}">{{ $bid->amount_label }}</a></b></td>
        <td class="nowrap"><x-admin.bid-status :bid="$bid" /></td>
        @unless ($short)<td class="nowrap">{{ $bid->duration_label }}</td>@endunless
        @unless ($short)<td class="nowrap">{{ $bid->viewed_at?->format('j M') ?? 'Not yet' }}@if ($bid->shortlisted_at) <i class="bi bi-bookmark-star-fill text-primary" title="Shortlisted" aria-label="Shortlisted"></i>@endif</td>@endunless
        @unless ($short && $freelancer)<td class="nowrap">{{ $bid->created_at->format('j M Y') }}</td>@endunless
      </tr>
    @endforeach
  </tbody>
</table></div>
