{{-- Milestones of an offer, a contract or a bid. $milestones: [{title, amount, due_on, status?, label?}], $currency --}}
<div class="fl-milestones">
  @foreach ($milestones as $m)
    <div @class(['fl-ms', 'is-active' => ($m['status'] ?? null) === 'active', 'is-done' => ($m['status'] ?? null) === 'approved'])>
      <span class="fl-ms__n">{{ $loop->iteration }}</span>
      <div class="break-anywhere"><h3>{{ $m['title'] }}</h3>@if ($m['due_on'])<span class="fl-ms__due"><i class="bi bi-calendar3"></i>Due {{ \Illuminate\Support\Carbon::parse($m['due_on'])->format('j M Y') }}</span>@endif</div>
      <div class="text-right"><strong class="fl-amount">{{ \App\Support\Money::format($m['amount'], $currency) }}</strong>@isset($m['label'])<br><span class="help">{{ $m['label'] }}</span>@endisset</div>
    </div>
  @endforeach
</div>
