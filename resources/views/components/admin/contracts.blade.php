@props(['contracts', 'client' => true, 'freelancer' => true, 'short' => false])
{{-- short: beside another column, without the approved amount and the date --}}
<div class="table-wrap"><table class="table">
  <thead><tr><th>Contract</th>@if ($client)<th>Client</th>@endif @if ($freelancer)<th>Freelancer</th>@endif<th class="num">Amount</th><th>Status</th><th>Milestones</th>@unless ($short)<th class="num">Approved</th>@endunless @unless ($short)<th>Started</th>@endunless</tr></thead>
  <tbody>
    @foreach ($contracts as $contract)
      @php [$done, $total, $approved] = $contract->progress(); @endphp
      <tr>
        <td><div class="t-title"><div><strong><a href="{{ route('admin.contracts.show', $contract) }}">{{ $contract->title }}</a></strong><span>#{{ $contract->id }} · {{ $contract->isFixed() ? 'Fixed price' : 'Hourly' }}</span></div></div></td>
        @if ($client)<td><a href="{{ route('admin.users.show', $contract->client) }}">{{ $contract->client->display_name }}</a></td>@endif
        @if ($freelancer)<td><a href="{{ route('admin.users.show', $contract->freelancer) }}">{{ $contract->freelancer->full_name }}</a></td>@endif
        <td class="num nowrap"><b>{{ $contract->amount_label }}</b></td>
        <td class="nowrap"><span class="fl-status fl-status--{{ $contract->status === 'cancelled' ? 'bad' : $contract->status_class }}">{{ $contract->status_label }}</span></td>
        <td><x-admin.progress :done="$done" :total="$total" /></td>
        @unless ($short)<td class="num nowrap">{{ $total ? \App\Support\Money::format($approved, $contract->currency) : '—' }}</td>@endunless
        @unless ($short)<td class="nowrap">{{ $contract->start_date->format('j M Y') }}</td>@endunless
      </tr>
    @endforeach
  </tbody>
</table></div>
