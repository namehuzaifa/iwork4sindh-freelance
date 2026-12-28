@props(['contracts', 'totals', 'client' => true, 'freelancer' => true])
{{-- Money of each project (App\Services\Admin\Earnings::contracts()), with what all of them add up to in the last line. --}}
@use('App\Support\Money')
@php $isMixed = count($totals['agreed'] + $totals['earned']) > 1; @endphp
<div class="table-wrap"><table class="table table--money">
  <thead><tr><th>Project</th>@if ($client)<th>Client</th>@endif @if ($freelancer)<th>Freelancer</th>@endif<th>Status</th><th class="num">Agreed</th><th class="num">{{ $freelancer && ! $client ? 'Paid' : 'Earned' }}</th><th class="num">Waiting</th><th class="num">To do</th><th>Milestones</th></tr></thead>
  <tbody>
    @foreach ($contracts as $contract)
      @php $cell = fn (float $amount) => $amount ? Money::format($amount, $contract->currency) : '—'; @endphp
      <tr>
        <td><div class="t-title"><div><strong><a href="{{ route('admin.contracts.show', $contract) }}">{{ $contract->title }}</a></strong><span>#{{ $contract->id }} · {{ $contract->isFixed() ? 'Fixed price' : 'Hourly' }}</span></div></div></td>
        @if ($client)<td><a href="{{ route('admin.users.show', [$contract->client, 'tab' => 'earnings']) }}">{{ $contract->client->display_name }}</a></td>@endif
        @if ($freelancer)<td><a href="{{ route('admin.users.show', [$contract->freelancer, 'tab' => 'earnings']) }}">{{ $contract->freelancer->full_name }}</a></td>@endif
        <td class="nowrap"><span class="fl-status fl-status--{{ $contract->status === 'cancelled' ? 'bad' : $contract->status_class }}">{{ $contract->status_label }}</span></td>
        <td class="num nowrap">{{ $contract->amount_label }}</td>
        <td class="num nowrap">@if ($contract->isFixed())<b @class(['is-earned' => $contract->earned > 0])>{{ $contract->earned ? $cell($contract->earned) : Money::format(0, $contract->currency) }}</b>@else<span class="adm-none" title="Hourly contracts have no milestones">Not recorded</span>@endif</td>
        <td class="num nowrap">{{ $cell($contract->waiting) }}</td>
        <td class="num nowrap">{{ $cell($contract->to_do) }}</td>
        <td><x-admin.progress :done="$contract->done_steps" :total="$contract->all_steps" />@if ($contract->last_paid)<small class="adm-paid" title="The last milestone was approved on this day">{{ $contract->last_paid->format('j M Y') }}</small>@endif</td>
      </tr>
    @endforeach
  </tbody>
  <tfoot><tr>
    <th colspan="{{ 2 + (int) $client + (int) $freelancer }}" scope="row">Total of {{ number_format($totals['projects']) }} {{ Str::plural('project', $totals['projects']) }}</th>
    @foreach (['agreed', 'earned', 'waiting', 'to_do'] as $key)<td class="num">{{ Money::list($totals[$key]) }}@if ($isMixed && count($totals[$key]) > 1)<small>about {{ Money::format(round($totals['rupees'][$key]), 'PKR') }}</small>@endif</td>@endforeach
    <td>{{ number_format($totals['steps']) }} approved</td>
  </tr></tfoot>
</table></div>
