@props(['milestones', 'client' => true, 'freelancer' => true])
<div class="table-wrap"><table class="table">
  <thead><tr><th>Milestone</th>@if ($client)<th>Client</th>@endif @if ($freelancer)<th>Freelancer</th>@endif<th class="num">Amount</th><th>Status</th><th>Due</th><th>Submitted</th><th>Approved</th></tr></thead>
  <tbody>
    @foreach ($milestones as $m)
      @php $late = $m->due_on && $m->due_on->lt(today()) && $m->status !== \App\Models\Milestone::APPROVED && ! $m->isStopped(); @endphp
      <tr>
        <td><div class="t-title"><div><strong>{{ $m->title }}</strong><span><a href="{{ route('admin.contracts.show', $m->contract) }}">{{ $m->contract->title }}</a></span></div></div></td>
        @if ($client)<td><a href="{{ route('admin.users.show', $m->contract->client) }}">{{ $m->contract->client->display_name }}</a></td>@endif
        @if ($freelancer)<td><a href="{{ route('admin.users.show', $m->contract->freelancer) }}">{{ $m->contract->freelancer->full_name }}</a></td>@endif
        <td class="num nowrap"><b>{{ $m->amount_label }}</b></td>
        <td class="nowrap"><span class="fl-status fl-status--{{ $m->status_class }}">{{ $m->status_label }}</span></td>
        <td class="nowrap">@if ($m->due_on)<span @class(['text-danger' => $late])>{{ $m->due_on->format('j M Y') }}@if ($late)<br><small>{{ $m->due_on->diffInDays(today()) < 1 ? 'today' : (int) $m->due_on->diffInDays(today()).' '.Str::plural('day', (int) $m->due_on->diffInDays(today())).' late' }}</small>@endif</span>@else<span class="adm-none">—</span>@endif</td>
        <td class="nowrap">{{ $m->submitted_at?->format('j M Y') ?? '—' }}</td>
        <td class="nowrap">{{ $m->approved_at?->format('j M Y') ?? '—' }}</td>
      </tr>
    @endforeach
  </tbody>
</table></div>
