{{-- The content of a proposal, for the freelancer who sent it and the client who received it. Needs $proposal with project and attachments. --}}
@php $project = $proposal->project; @endphp
<div class="fl-facts">
  <div class="fl-fact"><i class="bi bi-cash-stack"></i><div><strong class="fl-amount">{{ $proposal->amount_label }}</strong><span>Proposed {{ $project->budget_type === 'hourly' ? 'rate' : 'price' }}@if ($proposal->currency !== $project->currency) · in {{ $proposal->currency }}@endif</span></div></div>
  <div class="fl-fact"><i class="bi bi-calendar3"></i><div><strong>{{ $proposal->duration_label }}</strong><span>Estimated duration</span></div></div>
  <div class="fl-fact"><i class="bi bi-play-circle"></i><div><strong>{{ $proposal->start_date->isToday() ? 'Today' : $proposal->start_date->format('j M Y') }}</strong><span>Can start</span></div></div>
  <div class="fl-fact"><i class="bi bi-clock-history"></i><div><strong>{{ $proposal->created_at->format('j M Y') }}</strong><span>Submitted</span></div></div>
</div>
@if ($project->budget_type === 'fixed')
  <h3 class="mt-8" style="font-size:var(--fs-md)">Payment</h3>
  @if ($proposal->milestones)
    <p class="help mb-4">By milestone: the client approves each step.</p>
    @include('offers._milestones', ['milestones' => $proposal->milestones, 'currency' => $proposal->currency])
  @else
    <p class="text-muted mb-0">One payment of <b class="fl-amount">{{ $proposal->amount_label }}</b> when the project is done.</p>
  @endif
@endif
@if ($proposal->undertaking)<p class="help mt-4 mb-0"><i class="bi bi-patch-check text-green"></i> Undertaking signed by the freelancer on {{ $proposal->undertaking->signed_at->format('j M Y') }}</p>@endif
<h3 class="mt-8" style="font-size:var(--fs-md)">Cover letter</h3>
<x-rich class="rich--muted" :value="$proposal->cover_letter" />
@if ($project->screening_question)
  <h3 class="mt-6" style="font-size:var(--fs-md)">Screening question</h3>
  <div class="note break-anywhere"><i class="bi bi-question-circle"></i><div><strong>{{ $project->screening_question }}</strong><br>@if ($proposal->screening_answer)<x-rich :value="$proposal->screening_answer" />@else—@endif</div></div>
@endif
@if ($proposal->attachments->isNotEmpty())
  <h3 class="mt-6" style="font-size:var(--fs-md)">Attachments</h3>
  <div class="fl-files">
    @foreach ($proposal->attachments as $file)
      <x-file-card :file="$file" />
    @endforeach
  </div>
@endif
