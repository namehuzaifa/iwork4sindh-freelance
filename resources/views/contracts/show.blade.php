@extends('layouts.app')
@section('title', $contract->title.' · Workspace')
@section('description', 'Milestones, files and activity for your project.')
@use('App\Models\Milestone')
@use('App\Support\Money')
@php
  $client = $contract->client;
  $f = $contract->freelancer;
  $fixed = $contract->isFixed();
  $active = $contract->isActive();
  [$done, $total, $approvedAmount] = $contract->progress();
  // Milestones go one after another, so at most one is being worked on or waiting for review
  $working = $contract->milestones->first(fn ($m) => $m->isOpenForWork());
  $inReview = $contract->milestones->firstWhere('status', Milestone::SUBMITTED);
  $changing = $working?->status === Milestone::CHANGES ? $working : null;
  $lastChange = $changing?->lastUpdate(\App\Models\MilestoneUpdate::CHANGES);
  $lastSent = $inReview?->lastUpdate(\App\Models\MilestoneUpdate::SUBMITTED);
  $msNumber = fn ($m) => $contract->milestones->search(fn ($x) => $x->is($m)) + 1;
  $waitingOnMe = $active && (($isClient && $inReview) || (! $isClient && $changing));
  $myReview = $contract->reviewBy($me);
  $chatDeletes = $conversation->purged_at ? null : $conversation->deletesOn();
  $theirReview = $contract->reviewBy($other);
  // A report goes to the iWork4Sindh team only; one open report per person at a time
  $openReport = $reports->first(fn ($r) => $r->isOpen());
  $answered = $openReport ? null : $reports->first(fn ($r) => $r->handled_at?->gt(now()->subDays(30)));
  $canReport = $contract->canBeReported() && ! $openReport;
  if ($errors->files->any()) { $tab = 'files'; }
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a><i class="bi bi-chevron-right"></i><a href="{{ route('workspace') }}">Contracts</a><i class="bi bi-chevron-right"></i><span aria-current="page">Workspace</span></nav>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if (session('error'))<x-note icon="bi-exclamation-circle" warn>{{ session('error') }}</x-note>@endif
    @if ($active && $fixed && $total && $done === $total)
      <x-note icon="bi-trophy">All milestones are approved. When you are both happy, end the contract and leave feedback. <button class="btn btn-soft btn-sm mt-2" type="button" data-modal-open="endModal">End contract</button></x-note>
    @elseif ($contract->cancel_reason)
      <x-note icon="bi-x-octagon" warn>The iWork4Sindh team cancelled this contract on {{ $contract->ended_at?->format('j M Y') }}. Reason: {{ $contract->cancel_reason }}
        @if ($chatDeletes)<br><b>The chat is closed. Its messages and the files shared in it will be deleted on {{ $chatDeletes->format('j M Y') }}.</b>@endif
        @unless ($myReview)<br><button class="btn btn-soft btn-sm mt-2" type="button" data-modal-open="reviewModal"><i class="bi bi-star"></i>Leave feedback for {{ $other->display_name }}</button>@endunless
      </x-note>
    @elseif (! $active)
      <x-note icon="bi-flag">This contract ended on {{ $contract->ended_at?->format('j M Y') }}{{ $contract->endedBy ? ' ('.($contract->endedBy->is($me) ? 'by you' : 'by '.$contract->endedBy->display_name).')' : '' }}. You can still read everything here.
        @if ($chatDeletes)<br><b>The chat is closed. Its messages and the files shared in it will be deleted on {{ $chatDeletes->format('j M Y') }}.</b> Milestones and the files sent with them stay.@endif
        @unless ($myReview)<button class="btn btn-soft btn-sm mt-2" type="button" data-modal-open="reviewModal"><i class="bi bi-star"></i>Leave feedback for {{ $other->display_name }}</button>@endunless
      </x-note>
    @endif

    @if ($openReport)
      <x-callout tone="info" icon="bi-shield-exclamation" :title="'You reported a problem to the iWork4Sindh team · '.$openReport->status_label"
        :meta="$openReport->reason_label.' · sent '.$openReport->created_at->format('j M Y, g:i A').' · '.$openReport->files->count().' '.Str::plural('file', $openReport->files->count()).' of proof'">
        <p class="help mb-0">Our team is looking into it and will answer you here and by email. {{ $other->display_name }} is not told about your report.</p>
        @include('contracts._files', ['files' => $openReport->files])
      </x-callout>
    @elseif ($answered)
      <x-callout tone="good" icon="bi-shield-check" title="The iWork4Sindh team answered your report" :meta="$answered->reason_label.' · answered '.$answered->handled_at->format('j M Y')">
        <div class="fl-callout__body pre-line">{{ $answered->admin_note }}</div>
        @if ($canReport)
          <x-slot:actions><button class="btn btn-outline btn-sm" type="button" data-modal-open="reportModal"><i class="bi bi-exclamation-octagon"></i>Report another problem</button></x-slot:actions>
        @endif
      </x-callout>
    @endif

    @if ($active && $fixed && $changing)
      <x-callout tone="warn" icon="bi-arrow-repeat" :title="$isClient ? 'You asked for changes to “'.$changing->title.'”' : $client->display_name.' asked for changes to “'.$changing->title.'”'"
        :meta="'Milestone '.$msNumber($changing).' of '.$total.($lastChange ? ' · '.$lastChange->created_at->diffForHumans() : '')">
        @if ($lastChange?->note)<div class="fl-callout__body"><x-rich :value="$lastChange->note" /></div>@endif
        @if ($isClient)<p class="help mt-4 mb-0">Waiting for {{ $f->first_name }} to send the revised work. You will be told when it arrives.</p>@endif
        @unless ($isClient)
          <x-slot:actions>
            <button class="btn btn-primary btn-sm" type="button" data-modal-open="submitModal"><i class="bi bi-upload"></i>Submit revised work</button>
            <a class="btn btn-outline btn-sm" href="{{ route('messages.show', $conversation->id) }}"><i class="bi bi-chat-dots"></i>Ask {{ $client->display_name }}</a>
          </x-slot:actions>
        @endunless
      </x-callout>
    @elseif ($active && $fixed && $inReview)
      @php $sentFiles = $lastSent?->files ?? collect(); @endphp
      <x-callout tone="info" icon="bi-inbox" :title="$isClient ? $f->full_name.' submitted “'.$inReview->title.'” for your review' : 'Your work for “'.$inReview->title.'” is with '.$client->display_name.' for review'"
        :meta="'Milestone '.$msNumber($inReview).' of '.$total.($lastSent ? ' · sent '.$lastSent->created_at->diffForHumans() : '').' · '.($sentFiles->count() ? $sentFiles->count().' '.Str::plural('file', $sentFiles->count()).' attached' : 'no files attached')">
        @if ($lastSent?->note)<div class="fl-callout__body"><x-rich :value="$lastSent->note" /></div>@endif
        @include('contracts._files', ['files' => $sentFiles])
        @if ($isClient)
          <x-slot:actions>
            <form method="post" action="{{ route('milestones.approve', [$contract->id, $inReview->id]) }}" data-confirm="Approve “{{ $inReview->title }}”?{{ $msNumber($inReview) < $total ? ' The next milestone starts.' : '' }}" data-once>@csrf<button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check2"></i>Approve</button></form>
            <button class="btn btn-outline btn-sm" type="button" data-modal-open="changesModal"><i class="bi bi-arrow-repeat"></i>Request changes</button>
          </x-slot:actions>
        @else
          <p class="help mt-4 mb-0">You will be told when {{ $client->display_name }} approves it or asks for changes.</p>
        @endif
      </x-callout>
    @endif

    <div class="card mb-6">
      <div class="fl-ws-head">
        <div class="break-anywhere"><span class="fl-status fl-status--{{ $contract->status_class }}">{{ $contract->status_label }}</span>
          <h1 class="mt-4" style="font-size:var(--fs-2xl);margin-bottom:6px">{{ $contract->title }}</h1>
          <div class="fl-row__meta">
            <span class="fl-mini"><x-avatar :user="$client" size="sm" /><span>Client: <b>{{ $client->display_name }}</b></span></span>
            <span class="fl-mini"><x-avatar :user="$f" size="sm" /><span>Freelancer: <b>{{ $f->full_name }}</b></span></span>
            <span class="fl-amount">{{ $fixed ? 'Fixed price' : 'Hourly' }} · {{ $contract->amount_label }}</span>
          </div>
        </div>
        <div class="row">
          <a class="btn btn-outline btn-sm" href="{{ route('messages.show', $conversation->id) }}"><i class="bi bi-chat-dots"></i>Message @if ($unread)<span class="fl-count" aria-label="{{ $unread }} unread">{{ $unread }}</span>@endif</a>
          @if ($active)<button class="btn btn-ghost btn-sm" type="button" data-modal-open="endModal"><i class="bi bi-flag"></i>End contract</button>@endif
          @if ($canReport)<button class="btn btn-ghost btn-sm" type="button" data-modal-open="reportModal"><i class="bi bi-exclamation-octagon"></i>Report a problem</button>@endif
        </div>
      </div>
      <div class="mt-6">
        <div class="row-between help" style="margin-bottom:6px">
          <span>{{ $fixed ? "{$done} of {$total} milestones approved" : ($contract->weekly_limit.' hours/week · hourly contract') }}</span>
          <span>{!! $fixed ? '<b>'.e(Money::format($approvedAmount, $contract->currency)).'</b> of '.e(Money::format($contract->amount, $contract->currency)).' approved' : e($contract->amount_label) !!}</span>
        </div>
        <div class="progress" role="progressbar" aria-label="Milestones approved" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $done }}"><span style="width:{{ $total ? round($done / $total * 100) : 0 }}%"></span></div>
      </div>
    </div>

    <div class="fl-layout fl-layout--right">
      <div class="card card--flush" data-tabset>
        <div class="fl-tabbar" style="padding-inline:var(--s-6);margin-bottom:0" role="tablist">
          @foreach (\App\Http\Controllers\ContractController::TABS as $key => $label)
            <button type="button" role="tab" data-tab="{{ $key }}" @class(['is-active' => $tab === $key]) aria-selected="{{ $tab === $key ? 'true' : 'false' }}">{{ $label }}@if ($key === 'files' && $contract->files->isNotEmpty())<span class="count">{{ $contract->files->count() }}</span>@elseif ($key === 'ms' && $waitingOnMe)<span class="count count--alert" aria-label="needs your action">1</span>@endif</button>
          @endforeach
        </div>

        <div data-panel="ms" style="padding:var(--s-2) var(--s-6)" @if ($tab !== 'ms') hidden @endif>
          @if (! $fixed)
            <x-empty icon="bi-clock-history" title="Hourly contract" :text="'Work is billed at '.$contract->amount_label.', up to '.$contract->weekly_limit.' hours a week. Use messages to agree on hours and deliverables.'" />
          @else
            <div class="fl-milestones">
              @foreach ($contract->milestones as $m)
                <div @class(['fl-ms', 'is-done' => $m->status === Milestone::APPROVED, 'is-active' => in_array($m->status, [Milestone::ACTIVE, Milestone::SUBMITTED, Milestone::CHANGES], true)])>
                  <span class="fl-ms__n">@if ($m->status === Milestone::APPROVED)<i class="bi bi-check-lg" aria-label="Approved"></i>@else{{ $loop->iteration }}@endif</span>
                  <div class="break-anywhere">
                    <h3>{{ $m->title }} <span class="fl-amount fl-ms__amt">{{ Money::format($m->amount, $contract->currency) }}</span></h3>
                    <span class="fl-ms__due"><i class="bi bi-calendar3"></i>{{ $m->status === Milestone::APPROVED ? 'Approved '.$m->approved_at?->format('j M Y') : ($m->due_on ? 'Due '.$m->due_on->format('j M Y') : 'No due date') }}</span>
                  </div>
                  @if ($active && $isClient && $m->status === Milestone::SUBMITTED)
                    <div class="fl-ms__actions">
                      <button class="btn btn-outline btn-sm" type="button" data-modal-open="changesModal">Request changes</button>
                      <form method="post" action="{{ route('milestones.approve', [$contract->id, $m->id]) }}" data-confirm="Approve “{{ $m->title }}”? The next milestone starts." data-once>@csrf<button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-check2"></i>Approve</button></form>
                    </div>
                  @elseif ($active && ! $isClient && $m->isOpenForWork())
                    <div class="fl-ms__actions">@if ($m->status === Milestone::CHANGES)<span class="fl-status fl-status--changes">Changes requested</span>@endif
                      <button class="btn btn-primary btn-sm" type="button" data-modal-open="submitModal"><i class="bi bi-upload"></i>{{ $m->status === Milestone::CHANGES ? 'Submit revised work' : 'Submit work' }}</button></div>
                  @else
                    <span class="fl-status fl-status--{{ $m->status_class }}">{{ $m->labelFor($me) }}</span>
                  @endif
                  @if ($m->updates->isNotEmpty())
                    @include('contracts._history', ['milestone' => $m])
                  @endif
                </div>
              @endforeach
            </div>
          @endif
        </div>

        <div data-panel="files" style="padding:var(--s-6)" @if ($tab !== 'files') hidden @endif>
          @if ($chatDeletes && $contract->files->whereNotNull('message_id')->isNotEmpty())
            <div class="note mb-6"><i class="bi bi-clock-history"></i><div>Files shared in the chat are deleted with its messages on <b>{{ $chatDeletes->format('j M Y') }}</b>. Download the ones you need before then.</div></div>
          @endif
          @if ($contract->files->isEmpty())
            <p class="text-muted">No files yet. Files shared here, with submitted work or in messages appear in this list.</p>
          @else
            <div class="fl-files">
              @foreach ($contract->files as $file)
                <x-file-card :file="$file" :meta="$file->origin_label.' · '.$file->created_at->format('j M Y')" />
              @endforeach
            </div>
          @endif
          @if ($active)
            <form class="mt-6" method="post" action="{{ route('contracts.files.store', $contract->id) }}" enctype="multipart/form-data" data-once>
              @csrf
              <x-file-drop id="wsFiles" title="Share files with {{ $other->display_name }}" />
              @error('files', 'files')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
              @error('files.*', 'files')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
              <button class="btn btn-primary btn-sm mt-4" type="submit"><i class="bi bi-upload"></i>Share files</button>
            </form>
          @endif
        </div>

        <div data-panel="act" style="padding:var(--s-6)" @if ($tab !== 'act') hidden @endif>
          <div class="fl-activity">
            @forelse ($contract->events as $event)
              <div class="fl-act"><span @class(['icon-box', 'icon-box--green' => $event->is_green])><i class="bi {{ $event->icon }}"></i></span><div class="break-anywhere">{{ $event->text }}<small>{{ $event->created_at->format('j M Y, g:i A') }}</small></div></div>
            @empty
              <div class="fl-act"><span class="icon-box icon-box--green"><i class="bi bi-flag"></i></span><div>Contract started<small>{{ $contract->created_at->format('j M Y, g:i A') }}</small></div></div>
            @endforelse
          </div>
        </div>

        <div data-panel="terms" style="padding:var(--s-6)" @if ($tab !== 'terms') hidden @endif>
          <div class="fl-review-box"><dl>
            @php
              $fromBid = $contract->events->contains('type', 'hired') && $contract->offer?->proposal_id; // the client accepted the bid
              $termsUrl = ! $fromBid ? route('offers.show', $contract->offer_id)
                  : ($isClient ? route('projects.proposals', ['project' => $contract->project, 'proposal' => $contract->offer->proposal_id]) : route('proposals.show', $contract->offer->proposal_id));
            @endphp
            <dt>Contract</dt><dd>#{{ $contract->id }} · {{ $fromBid ? 'proposal accepted' : 'offer accepted' }} {{ $contract->created_at->format('j M Y') }}</dd>
            <dt>{{ $fixed ? 'Fixed price' : 'Hourly rate' }}</dt><dd>{{ $contract->amount_label }}@unless ($fixed) · up to {{ $contract->weekly_limit }} hours/week @endunless</dd>
            <dt>Currency</dt><dd>{{ $contract->currency }}</dd>
            <dt>Start date</dt><dd>{{ $contract->start_date->format('j M Y') }}</dd>
            <dt>Expected end</dt><dd>{{ $contract->end_date?->format('j M Y') ?? 'Not set' }}</dd>
            @if ($fixed)<dt>Milestones</dt><dd>{{ $total }}</dd>@endif
            <dt>Scope</dt><dd><x-rich :value="$contract->scope" /></dd>
            <dt>Payments</dt><dd>Arranged between the client and the freelancer. iWork4Sindh does not process payments.</dd>
          </dl></div>
          <div class="row mt-6"><a class="btn btn-outline btn-sm" href="{{ $termsUrl }}"><i class="bi bi-file-earmark-text"></i>{{ $fromBid ? 'Accepted proposal' : 'Original offer' }}</a><a class="btn btn-outline btn-sm" href="{{ route('projects.show', $contract->project) }}"><i class="bi bi-eye"></i>Project post</a></div>
        </div>
      </div>

      <aside class="fl-side">
        <div class="card"><h2 class="card-title tag-title">{{ $isClient ? 'Your freelancer' : 'Your client' }}</h2>
          <a class="fl-mini" href="{{ $other->profile_url }}"><x-avatar :user="$other" /><div><strong>{{ $other->display_name }}</strong><small>{{ $other->location }}</small></div></a>
          <a class="btn btn-soft btn-sm btn-block mt-4" href="{{ route('messages.show', $conversation->id) }}">Open conversation</a>
        </div>
        @if ($contract->reviews->isNotEmpty())
          <div class="card"><h2 class="card-title tag-title">Feedback</h2>
            @foreach ($contract->reviews as $review)
              <div class="fl-review"><div class="fl-review__meta"><x-stars :rating="$review->rating" /><b>{{ $review->rating }}.0</b><span>{{ $review->reviewer->is($me) ? 'Your feedback' : 'From '.$review->reviewer->display_name }}</span>@if ($review->isHidden())<span><i class="bi bi-eye-slash"></i> Hidden from profiles by the iWork4Sindh team</span>@endif</div>@if ($review->comment)<p class="break-anywhere">“{{ $review->comment }}”</p>@endif</div>
            @endforeach
          </div>
        @endif
        <div class="card"><h2 class="card-title tag-title">Need help?</h2><p class="help">Our support team can help resolve any issue between client and freelancer.</p>
          @if ($canReport)<button class="btn btn-outline btn-sm btn-block mb-2" type="button" data-modal-open="reportModal"><i class="bi bi-exclamation-octagon"></i>Report a problem</button>@endif
          <a class="btn btn-ghost btn-sm btn-block" href="{{ route('contact') }}"><i class="bi bi-life-preserver"></i>Contact support</a></div>
      </aside>
    </div>
  </div>
</section>

@if ($working && $active && ! $isClient)
  <div class="modal" id="submitModal" @unless ($errors->submit->any()) hidden @endunless role="dialog" aria-modal="true" aria-labelledby="smTitle"><div class="modal__box">
    <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <h2 id="smTitle">{{ $changing ? 'Submit revised work' : 'Submit work for review' }}</h2><p class="text-muted break-anywhere">{{ $working->title }} · {{ Money::format($working->amount, $contract->currency) }}</p>
    @if ($changing && $lastChange?->note)<div class="fl-callout fl-callout--warn" style="padding:var(--s-3) var(--s-4);grid-template-columns:1fr;margin-bottom:var(--s-4)"><div><p class="fl-callout__title" style="font-size:var(--fs-sm)">What {{ $client->display_name }} asked for</p><x-rich class="rich--sm mt-2" :value="$lastChange->note" /></div></div>@endif
    <form class="form-stack" method="post" action="{{ route('milestones.submit', [$contract->id, $working->id]) }}" enctype="multipart/form-data" data-once>
      @csrf
      <div class="field"><label class="label" for="smNote">Message to client <span class="req">*</span></label><textarea class="textarea" id="smNote" name="note" rows="4" maxlength="3000" required placeholder="What you completed and how to review it…" data-editor>{{ old('note') }}</textarea>
        @error('note', 'submit')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror</div>
      <x-file-drop id="smFiles" title="Attach your work (optional)" />
      @error('files', 'submit')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
      @error('files.*', 'submit')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
      <button class="btn btn-primary btn-block" type="submit"><i class="bi bi-upload"></i>Submit for review</button>
    </form>
  </div></div>
@endif

@if ($inReview && $active && $isClient)
  <div class="modal" id="changesModal" @unless ($errors->changes->any()) hidden @endunless role="dialog" aria-modal="true" aria-labelledby="chTitle"><div class="modal__box">
    <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <h2 id="chTitle">Request changes</h2><p class="text-muted break-anywhere">Tell {{ $f->first_name }} what needs to change in “{{ $inReview->title }}”.</p>
    <form class="form-stack" method="post" action="{{ route('milestones.changes', [$contract->id, $inReview->id]) }}" data-once>
      @csrf
      <div class="field"><label class="label" for="chNote">What needs to change <span class="req">*</span></label><textarea class="textarea" id="chNote" name="note" rows="5" maxlength="2000" required placeholder="Be specific: what to change, where, and how it should look…" data-editor>{{ old('note') }}</textarea></div>
      @error('note', 'changes')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
      <button class="btn btn-primary btn-block" type="submit">Send request</button>
    </form>
  </div></div>
@endif

@if ($canReport)
  <div class="modal" id="reportModal" @unless ($errors->report->any()) hidden @endunless role="dialog" aria-modal="true" aria-labelledby="rpTitle"><div class="modal__box">
    <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <h2 id="rpTitle">Report a problem</h2>
    <p class="text-muted">Tell the iWork4Sindh team what went wrong on this contract. Only our team sees your report and your proof. {{ $other->display_name }} is not told.</p>
    <form class="form-stack" method="post" action="{{ route('contracts.report', $contract->id) }}" enctype="multipart/form-data" data-once>
      @csrf
      <fieldset class="field"><legend class="label">What is the problem? <span class="req">*</span></legend>
        <div class="fl-reasons">
          @foreach ($reasons as $code => $text)
            <label class="check"><input type="radio" name="reason" value="{{ $code }}" required @checked(old('reason') === $code)> {{ $text }}</label>
          @endforeach
        </div>
        @error('reason', 'report')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
      </fieldset>
      <div class="field"><label class="label" for="rpDetails">What happened? <span class="req">*</span></label><textarea class="textarea" id="rpDetails" name="details" rows="5" maxlength="3000" required placeholder="What was agreed, what happened and when, and any amounts involved…" data-editor>{{ old('details') }}</textarea>
        @error('details', 'report')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror</div>
      <div class="field"><span class="label">Proof <span class="req">*</span></span>
        <x-file-drop id="rpFiles" title="Attach proof" />
        <span class="help">For example screenshots of the chat or of what was agreed, a payment slip, or the work you received. Only our team can open these files.</span>
        @error('files', 'report')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
        @error('files.*', 'report')<span class="help text-danger" role="alert">{{ $message }}</span>@enderror</div>
      <button class="btn btn-primary btn-block" type="submit"><i class="bi bi-send"></i>Send report</button>
    </form>
  </div></div>
@endif

@foreach (['endModal' => ['end', $active, 'End contract & leave feedback', route('contracts.end', $contract->id), 'End contract & submit feedback'], 'reviewModal' => ['review', ! $active && ! $myReview, 'Leave feedback', route('contracts.review', $contract->id), 'Submit feedback']] as $modalId => [$bag, $show, $heading, $action, $button])
  @continue(! $show)
  <div class="modal" id="{{ $modalId }}" @unless ($errors->{$bag}->any()) hidden @endunless role="dialog" aria-modal="true" aria-labelledby="{{ $modalId }}Title"><div class="modal__box">
    <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
    <h2 id="{{ $modalId }}Title">{{ $heading }}</h2><p class="text-muted">How was working with {{ $other->display_name }}?</p>
    <form class="form-stack" method="post" action="{{ $action }}" @if ($bag === 'end') data-confirm="End this contract? Work can no longer be submitted or approved." @endif data-once>
      @csrf
      <x-rating-input id="{{ $bag }}Rating" />
      @error('rating', $bag)<span class="help text-danger" role="alert">{{ $message }}</span>@enderror
      <div class="field"><label class="label" for="{{ $bag }}Comment">Public feedback</label><textarea class="textarea" id="{{ $bag }}Comment" name="comment" rows="4" maxlength="2000" placeholder="Share your experience working together…">{{ old('comment') }}</textarea>
        <span class="help">Shown on {{ $other->display_name }}’s profile.</span></div>
      @if ($bag === 'end' && $fixed && $done < $total)<div class="note"><i class="bi bi-info-circle"></i><div>{{ $total - $done }} {{ Str::plural('milestone', $total - $done) }} {{ $total - $done === 1 ? 'is' : 'are' }} not approved yet. {{ $total - $done === 1 ? 'It stays' : 'They stay' }} as {{ $total - $done === 1 ? 'it is' : 'they are' }}.</div></div>@endif
      <button class="btn btn-primary btn-block" type="submit">{{ $button }}</button>
    </form>
  </div></div>
@endforeach
@endsection
