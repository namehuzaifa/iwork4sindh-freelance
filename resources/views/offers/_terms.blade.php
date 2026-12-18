{{-- Terms of an offer or a contract: $terms is an Offer or a Contract. $milestones: [{title, amount, due_on, status?}] --}}
<div class="fl-facts">
  <div class="fl-fact"><i class="bi bi-cash-stack"></i><div><strong class="fl-amount">{{ $terms->amount_label }}</strong><span>{{ $terms->budget_type === 'hourly' ? 'Hourly rate' : 'Fixed price' }}</span></div></div>
  @if ($terms->budget_type === 'hourly')<div class="fl-fact"><i class="bi bi-hourglass-split"></i><div><strong>{{ $terms->weekly_limit }} hrs/week</strong><span>Weekly limit</span></div></div>@endif
  <div class="fl-fact"><i class="bi bi-play-circle"></i><div><strong>{{ $terms->start_date->format('j M Y') }}</strong><span>Start date</span></div></div>
  <div class="fl-fact"><i class="bi bi-flag"></i><div><strong>{{ $terms->end_date?->format('j M Y') ?? 'Not set' }}</strong><span>Expected end</span></div></div>
</div>
<h3 class="mt-8" style="font-size:var(--fs-md)">Scope of work</h3>
<p class="text-muted pre-line break-anywhere">{{ $terms->scope }}</p>
@if ($terms->budget_type === 'fixed' && count($milestones))
  <h3 class="mt-6" style="font-size:var(--fs-md)">Milestones</h3>
  <div class="fl-milestones">
    @foreach ($milestones as $m)
      <div @class(['fl-ms', 'is-active' => ($m['status'] ?? null) === 'active', 'is-done' => ($m['status'] ?? null) === 'approved'])>
        <span class="fl-ms__n">{{ $loop->iteration }}</span>
        <div class="break-anywhere"><h3>{{ $m['title'] }}</h3>@if ($m['due_on'])<span class="fl-ms__due"><i class="bi bi-calendar3"></i>Due {{ \Illuminate\Support\Carbon::parse($m['due_on'])->format('j M Y') }}</span>@endif</div>
        <div class="text-right"><strong class="fl-amount">{{ \App\Support\Money::format($m['amount'], $terms->currency) }}</strong>@isset($m['label'])<br><span class="help">{{ $m['label'] }}</span>@endisset</div>
      </div>
    @endforeach
  </div>
@endif
