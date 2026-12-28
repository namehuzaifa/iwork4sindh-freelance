@extends('layouts.admin')
@section('title', $user->display_name)
@use('App\Support\Money')
@php
  $isClient = $user->isClient();
  $client = $user->clientProfile;
  $n = $numbers;
  $contracts_ = $n['contracts'];
  $counts = ['projects' => array_sum($n['projects']), 'bids' => $n['bids']['all'], 'contracts' => $contracts_->sum(), 'payments' => $n['milestones']['all']];
  [$rating, $reviewCount] = $user->ratingSummary();
@endphp
@section('head')
<a class="adm__back" href="{{ route($isClient ? 'admin.clients' : 'admin.freelancers') }}"><i class="bi bi-arrow-left"></i>{{ $isClient ? 'Clients' : 'Freelancers' }}</a>
<section class="card adm-person">
  <x-avatar :user="$user" size="lg" />
  <div class="adm-person__who">
    <div class="row"><h1>{{ $user->display_name }}</h1><x-admin.status :user="$user" /></div>
    <p>{{ $isClient ? 'Client' : 'Freelancer' }}@if ($user->freelancerProfile?->title ?? $client?->industry) · {{ $user->freelancerProfile?->title ?? $client?->industry }}@endif</p>
    <ul>
      <li><i class="bi bi-envelope"></i><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></li>
      @if ($user->phone)<li><i class="bi bi-telephone"></i><a href="tel:{{ $user->phone }}">{{ $user->phone }}</a></li>@endif
      @if ($user->location)<li><i class="bi bi-geo-alt"></i>{{ $user->location }}</li>@endif
      <li><i class="bi bi-calendar3"></i>Joined {{ $user->created_at->format('j M Y') }}</li>
      <li><i class="bi bi-clock"></i>{{ $user->isOnline() ? 'Online now' : ($user->last_seen_at ? 'Online '.$user->last_seen_at->diffForHumans() : 'Never online') }}</li>
    </ul>
  </div>
  <div class="adm-person__do">
  @if ($user->hasProfile() && ! $user->isSuspended() && $user->email_verified_at)<a class="btn btn-outline btn-sm" href="{{ $user->profile_url }}" target="_blank" rel="noopener"><i class="bi bi-eye"></i>Public profile</a>@endif
  @unless ($user->email_verified_at)<form method="post" action="{{ route('admin.users.verify-email', $user) }}" data-confirm="Mark this email as verified? Only do this if you know the address belongs to this person.">@csrf<button class="btn btn-outline btn-sm" type="submit"><i class="bi bi-envelope-check"></i>Mark email as verified</button></form>@endunless
  @if ($user->isSuspended())
    <form method="post" action="{{ route('admin.users.reactivate', $user) }}" data-confirm="Make this account active again?">@csrf<button class="btn btn-green btn-sm" type="submit"><i class="bi bi-check-circle"></i>Reactivate</button></form>
  @else
    <button class="btn btn-danger btn-sm" type="button" data-modal-open="suspend"><i class="bi bi-slash-circle"></i>Suspend</button>
  @endif
  </div>
</section>
@endsection
@section('content')
@if ($user->isSuspended())<div class="adm-alert adm-alert--bad"><i class="bi bi-slash-circle"></i><div>Suspended on {{ $user->suspended_at?->format('j M Y, g:i a') }}. Reason: {{ $user->suspended_reason }}</div></div>@endif
<nav class="adm-tabs adm-tabs--page" aria-label="Account">
  @foreach ($tabs as $key => $label)<a href="{{ route('admin.users.show', [$user] + ($key === 'overview' ? [] : ['tab' => $key])) }}" @class(['is-active' => $key === $tab]) @if ($key === $tab) aria-current="page" @endif>{{ $label }}@isset ($counts[$key])<b>{{ number_format($counts[$key]) }}</b>@endisset</a>@endforeach
</nav>

@if ($tab === 'overview')
  @php
    $done = $n['projects'];
    $posted = array_sum($done) - ($done['removed'] ?? 0);
    $decided = $n['bids']['hired'] + $n['bids']['lost'];
    $tabUrl = fn (string $to) => route('admin.users.show', [$user, 'tab' => $to]);
  @endphp
  <div class="nums">
    @if ($isClient)
      <x-admin.kpi label="Projects posted" icon="bi-megaphone" :value="number_format(array_sum($done))" :note="number_format($done['open'] ?? 0).' open · '.number_format($done['hired'] ?? 0).' hired · '.number_format($done['closed'] ?? 0).' closed'" :url="$tabUrl('projects')" />
      <x-admin.kpi label="Bids received" icon="bi-send" :value="number_format($n['bids']['all'])" :note="number_format($n['bids']['waiting']).' waiting for an answer'" :url="$tabUrl('bids')" />
      <x-admin.kpi label="Projects with a hire" icon="bi-person-check" :value="$posted ? round(100 * $contracts_->sum() / $posted).'%' : '—'" :note="number_format($contracts_->sum()).' '.Str::plural('freelancer', $contracts_->sum()).' hired · '.number_format($n['invitations']).' '.Str::plural('invitation', $n['invitations']).' sent'" />
    @else
      <x-admin.kpi label="Bids sent" icon="bi-send" :value="number_format($n['bids']['all'])" :note="number_format($n['bids']['waiting']).' waiting · '.number_format($n['bids']['lost']).' not chosen · '.number_format($n['bids']['withdrawn']).' withdrawn'" :url="$tabUrl('bids')" />
      <x-admin.kpi label="Bids won" icon="bi-trophy" :value="number_format($n['bids']['hired'])" :note="$decided ? round(100 * $n['bids']['hired'] / $decided).'% of the bids that were decided' : 'No bid was decided yet'" />
      <x-admin.kpi label="Invitations received" icon="bi-envelope-open" :value="number_format($n['invitations'])" note="from clients" />
    @endif
    <x-admin.kpi label="Active contracts" icon="bi-kanban" :value="number_format($contracts_['active'] ?? 0)" :note="number_format($contracts_['completed'] ?? 0).' completed · '.number_format($contracts_['cancelled'] ?? 0).' cancelled'" :url="$tabUrl('contracts')" />
    <x-admin.kpi label="Milestones approved" icon="bi-check2-circle" :value="number_format($n['milestones']['approved']).' of '.number_format($n['milestones']['all'])" :note="number_format($n['milestones']['working']).' in progress · '.number_format($n['milestones']['later']).' not started'" :url="$tabUrl('payments')" />
    <x-admin.kpi :label="$isClient ? 'Work to review' : 'Waiting for approval'" icon="bi-hourglass-split" :value="number_format($n['milestones']['waiting'])" :note="$n['overdue'] ? $n['overdue'].' '.Str::plural('milestone', $n['overdue']).' past the date' : 'Nothing is late'" :tone="$n['overdue'] ? 'bad' : null" :url="$tabUrl('payments')" />
    <x-admin.kpi :label="$isClient ? 'Paid' : 'Earned'" icon="bi-cash-stack" :value="Money::list($n['paid'])" :note="$n['open'] ? Money::list($n['open']).' still to approve' : 'approved milestones'" :url="$tabUrl('earnings')" />
    <x-admin.kpi label="Rating" icon="bi-star" :value="$reviewCount ? number_format($rating, 1) : '—'" :note="$reviewCount ? 'from '.$reviewCount.' '.Str::plural('review', $reviewCount) : 'No reviews yet'" :url="$tabUrl('reviews')" />
  </div>
  <div class="adm-cols">
    <div class="stack">
      <section class="card card--flush"><div class="card__head"><h2>Working on now</h2><a class="link-arrow" href="{{ $tabUrl('contracts') }}">All contracts <i class="bi bi-arrow-right"></i></a></div>
        @if ($running->isEmpty())<x-empty icon="bi-kanban" title="No contract in progress" />@else<x-admin.contracts :contracts="$running" :client="! $isClient" :freelancer="$isClient" short />@endif
      </section>
      <section class="card card--flush"><div class="card__head"><h2>{{ $isClient ? 'Latest bids received' : 'Latest bids' }}</h2><a class="link-arrow" href="{{ $tabUrl('bids') }}">All bids <i class="bi bi-arrow-right"></i></a></div>
        @if ($latestBids->isEmpty())<x-empty icon="bi-send" title="No bids yet" />@else<x-admin.bids :bids="$latestBids" :freelancer="$isClient" short />@endif
      </section>
    </div>
    <aside class="stack">
      <section class="card"><h2 class="card-title">{{ $isClient ? 'Paid' : 'Earned' }} per month</h2><p class="adm-sub">Approved milestones, about, in rupees.</p><x-admin.chart :rows="$n['months']->all()" :series="[[$isClient ? 'Paid' : 'Earned', 'one']]" money first="Month" /></section>
    </aside>
  </div>
@elseif ($tab === 'projects')
  <div class="card card--flush">@if ($projects->isEmpty())<x-empty icon="bi-megaphone" title="No projects yet" />@else @include('admin.projects._table', ['withClient' => false]) {{ $projects->links() }}@endif</div>
@elseif ($tab === 'bids')
  <p class="adm-sum">{{ number_format($n['bids']['all']) }} in all: <b>{{ number_format($n['bids']['waiting']) }}</b> waiting, <b>{{ number_format($n['bids']['hired']) }}</b> hired, <b>{{ number_format($n['bids']['lost']) }}</b> not chosen{{ $isClient ? '' : ', '.number_format($n['bids']['withdrawn']).' withdrawn' }}.</p>
  <div class="card card--flush">@if ($bids->isEmpty())<x-empty icon="bi-send" title="No bids yet" />@else<x-admin.bids :bids="$bids" :freelancer="$isClient" />{{ $bids->links() }}@endif</div>
@elseif ($tab === 'contracts')
  <div class="card card--flush">@if ($contracts->isEmpty())<x-empty icon="bi-kanban" title="No contracts yet" text="A contract starts when a client accepts a bid." />@else<x-admin.contracts :contracts="$contracts" :client="! $isClient" :freelancer="$isClient" />{{ $contracts->links() }}@endif</div>
@elseif ($tab === 'earnings')
  @php $top = $earned->first(fn ($c) => $c->earned > 0); $month = $n['months']->last(); @endphp
  <div class="nums">
    <x-admin.kpi :label="$isClient ? 'Total paid' : 'Total earned'" icon="bi-cash-stack" :value="Money::list($totals['earned'])" :note="count($totals['earned']) > 1 ? 'about '.Money::format(round($totals['rupees']['earned']), 'PKR').' together' : $totals['steps'].' approved '.Str::plural('milestone', $totals['steps'])" />
    <x-admin.kpi label="Average per project" icon="bi-calculator" :value="Money::format($totals['paid_projects'] ? round($totals['rupees']['earned'] / $totals['paid_projects']) : 0, 'PKR')" :note="$totals['paid_projects'].' of '.$totals['projects'].' '.Str::plural('project', $totals['projects']).($isClient ? ' paid for' : ' earned something')" />
    <x-admin.kpi label="Largest project" icon="bi-trophy" :value="$top ? Money::format($top->earned, $top->currency) : '—'" :note="$top ? Str::limit($top->title, 60) : 'Nothing approved yet'" :url="$top ? route('admin.contracts.show', $top) : null" />
    <x-admin.kpi label="This month" icon="bi-calendar3" :value="Money::format($month['values'][0], 'PKR')" :note="$month['label'].', about, in rupees'" />
  </div>
  @if ($earned->isEmpty())<div class="card"><x-empty icon="bi-cash-stack" title="No projects yet" text="A project appears here when a client accepts a bid." /></div>@else
    <section class="card card--flush"><div class="card__head"><h2>{{ $isClient ? 'Paid' : 'Earned' }} per project</h2></div><x-admin.earnings :contracts="$earned" :totals="$totals" :client="! $isClient" :freelancer="$isClient" />{{ $earned->links() }}</section>
    <section class="card"><h2 class="card-title">{{ $isClient ? 'Paid' : 'Earned' }} per month</h2><p class="adm-sub">Approved milestones, about, in rupees.</p><x-admin.chart :rows="$n['months']->all()" :series="[[$isClient ? 'Paid' : 'Earned', 'one']]" money first="Month" /></section>
  @endif
@elseif ($tab === 'payments')
  <div class="nums">
    <x-admin.kpi :label="$isClient ? 'Paid' : 'Earned'" icon="bi-cash-stack" :value="Money::list($n['paid'])" :note="$n['milestones']['approved'].' approved '.Str::plural('milestone', $n['milestones']['approved'])" />
    <x-admin.kpi label="Still to approve" icon="bi-hourglass-split" :value="Money::list($n['open'])" note="in contracts that are running" />
    <x-admin.kpi :label="$isClient ? 'Work to review' : 'Waiting for approval'" icon="bi-eye" :value="number_format($n['milestones']['waiting'])" :note="Str::plural('milestone', $n['milestones']['waiting'])" />
    <x-admin.kpi label="Past the date" icon="bi-calendar-x" :value="number_format($n['overdue'])" :note="Str::plural('milestone', $n['overdue'])" :tone="$n['overdue'] ? 'bad' : null" />
  </div>
  <div class="card card--flush">@if ($milestones->isEmpty())<x-empty icon="bi-cash-stack" title="No milestones yet" text="Fixed-price contracts have milestones; hourly contracts do not." />@else<x-admin.milestones :milestones="$milestones" :client="! $isClient" :freelancer="$isClient" />{{ $milestones->links() }}@endif</div>
@elseif ($tab === 'services')
  <div class="card card--flush">@if ($services->isEmpty())<x-empty icon="bi-box-seam" title="No services" text="Services are what a freelancer offers at a fixed price." />@else
    <div class="table-wrap"><table class="table"><thead><tr><th>Service</th><th>Category</th><th>From</th><th>Orders done</th><th>Rating</th><th>Status</th><th><span class="sr-only">Open</span></th></tr></thead><tbody>
      @foreach ($services as $service)<tr><td><div class="t-title"><div><strong><a href="{{ route('admin.services.show', $service) }}">{{ $service->title }}</a></strong><span>Added {{ $service->created_at->format('j M Y') }}</span></div></div></td><td>{{ $service->category->name }}</td><td class="nowrap">{{ $service->price_from_label }}</td><td>{{ number_format($service->orders_count) }}</td><td>{{ $service->reviews_count ? number_format($service->rating, 1)." ({$service->reviews_count})" : '—' }}</td><td><span class="fl-status fl-status--{{ $service->status_class }}">{{ $service->status_label }}</span></td><td><div class="adm-actions"><a class="btn btn-soft btn-sm" href="{{ route('admin.services.show', $service) }}">Open</a></div></td></tr>@endforeach
    </tbody></table></div>@endif
  </div>
@elseif ($tab === 'reviews')
  <div class="adm-grid">
    @foreach ([['Reviews received', $received, 'reviewer', 'by'], ['Reviews given', $given, 'reviewee', 'for']] as [$heading, $reviews, $who, $word])
      <section class="card"><h2 class="card-title">{{ $heading }} ({{ $reviews->count() }})</h2>
        @forelse ($reviews as $review)
          <div class="adm-review"><div class="row-between"><div><x-stars :rating="$review->rating" /> <b>{{ $review->rating }}.0</b> <span class="text-muted">{{ $word }} <a href="{{ route('admin.users.show', $review->$who) }}">{{ $review->$who->display_name }}</a> · {{ $review->created_at->format('j M Y') }}</span></div>@include('admin.reviews._actions')</div>
            @if ($review->comment)<p class="pre-line mb-0">“{{ $review->comment }}”</p>@endif<p class="help mb-0"><a href="{{ route('admin.contracts.show', $review->contract) }}">{{ $review->contract->title }}</a>@if ($review->isHidden()) · Hidden: {{ $review->hidden_reason }}@endif</p></div>
        @empty<p class="text-muted mb-0">None yet.</p>@endforelse
      </section>
    @endforeach
  </div>
  <section class="card"><h2 class="card-title">Reports on contracts ({{ $reports->count() }})</h2>
    @if ($reports->isEmpty())<p class="text-muted mb-0">None, neither sent nor received.</p>@else
      <ul class="adm-log">@foreach ($reports as $report)<li><a href="{{ route('admin.reports.show', $report) }}">#{{ $report->id }} {{ $report->reason_label }}</a> {{ $report->user_id === $user->id ? 'sent, against '.$report->reported->display_name : 'against this account, from '.$report->reporter->display_name }}<small>{{ $report->status_label }} · {{ $report->contract->title }} · {{ $report->created_at->format('j M Y') }}</small></li>@endforeach</ul>@endif
  </section>
  @include('admin.reviews._modal')
@elseif ($tab === 'profile')
  <div class="adm-cols">
    <div class="card"><h2 class="card-title">{{ $isClient ? 'Client profile' : 'Freelancer profile' }}</h2>
      @if ($profile)
        <dl class="adm-dl">
          <dt>Category</dt><dd>{{ $profile->category?->name ?? '—' }}</dd>
          <dt>Level</dt><dd>{{ $profile->level_label }}</dd>
          <dt>Hourly rate</dt><dd>{{ \App\Support\Money::format($profile->hourly_rate, $profile->rate_currency) }}/hr</dd>
          <dt>Availability</dt><dd>{{ $profile->availability_label }}</dd>
          <dt>Visibility</dt><dd>{{ $profile->visibility_label }}</dd>
          <dt>Profile strength</dt><dd>{{ $profile->strength }}%</dd>
          <dt>Skills</dt><dd>@foreach ($profile->skills as $skill)<span class="chip chip--sm">{{ $skill->name }}</span> @endforeach</dd>
          <dt>Languages</dt><dd>{{ $profile->languages->map(fn ($l) => "{$l->name} ({$l->level})")->implode(', ') ?: '—' }}</dd>
          <dt>Work history</dt><dd>@forelse ($profile->experiences as $item)<div>{{ $item->title }} — {{ $item->company }} <span class="text-muted">{{ $item->summary }}</span>@if ($item->description)<x-rich class="rich--sm rich--muted" :value="$item->description" />@endif</div>@empty — @endforelse</dd>
          <dt>Education</dt><dd>@forelse ($profile->educations as $item)<div>{{ $item->heading }} <span class="text-muted">{{ $item->summary }}</span>@if ($item->description)<x-rich class="rich--sm rich--muted" :value="$item->description" />@endif</div>@empty — @endforelse</dd>
          <dt>Certificates</dt><dd>@forelse ($profile->certifications as $item)<div>{{ $item->name }} @if ($item->file_path)<a href="{{ route('certificates.show', $item) }}" target="_blank" rel="noopener">Open file</a>@endif</div>@empty — @endforelse</dd>
          <dt>Portfolio</dt><dd>@forelse ($profile->portfolioItems as $item)<div>@if ($user->isSuspended() || ! $user->email_verified_at){{ $item->title }}@else<a href="{{ route('freelancers.portfolio', [$user->slug, $item->id]) }}" target="_blank" rel="noopener">{{ $item->title }}</a>@endif</div>@empty — @endforelse</dd>
          <dt>Introduction video</dt><dd>@if ($profile->video_id)<a href="{{ \App\Support\YouTube::address($profile->video_id) }}" target="_blank" rel="noopener">Open on YouTube</a>@else — @endif</dd>
          <dt>Linked accounts</dt><dd>@forelse ($profile->links ?? [] as $site => $link)<div><a href="{{ $link }}" target="_blank" rel="noopener noreferrer nofollow">{{ config("marketplace.linked_accounts.{$site}.0", $site) }}</a></div>@empty — @endforelse</dd>
          <dt>Overview</dt><dd><x-rich :value="$profile->overview" /></dd>
        </dl>
      @elseif ($client)
        <dl class="adm-dl">
          <dt>Name</dt><dd>{{ $client->display_name }}</dd>
          <dt>Type</dt><dd>{{ ucfirst($client->account_type) }}</dd>
          <dt>Industry</dt><dd>{{ $client->industry ?: '—' }}</dd>
          <dt>Size</dt><dd>{{ $client->company_size ?: '—' }}</dd>
          <dt>Website</dt><dd>@if ($client->website)<a href="{{ $client->website }}" target="_blank" rel="noopener noreferrer nofollow">{{ $client->website }}</a>@else — @endif</dd>
          <dt>Contact person</dt><dd>{{ implode(', ', array_filter([$client->contact_name, $client->contact_role])) ?: '—' }}</dd>
          <dt>About</dt><dd>@if ($client->about)<x-rich :value="$client->about" />@else—@endif</dd>
        </dl>
      @else<p class="text-muted mb-0">The profile was not filled in yet.</p>@endif
    </div>
    <aside class="card"><h2 class="card-title">Account</h2>
      <dl class="adm-dl adm-dl--narrow">
        <dt>Full name</dt><dd>{{ $user->full_name }}</dd>
        <dt>Email</dt><dd>{{ $user->email }} @if ($user->email_verified_at)<span class="badge badge-green">Verified</span>@else<span class="badge badge-warning">Not verified</span>@endif</dd>
        <dt>Phone</dt><dd>{{ $user->phone ?: '—' }}</dd>
        <dt>Logs in with</dt><dd>{{ implode(' and ', array_filter([$user->password ? 'Password' : null, $user->google_id ? 'Google' : null])) }}</dd>
        <dt>Last login</dt><dd>{{ $user->last_login_at?->format('j M Y, g:i a') ?? 'Never' }}</dd>
        <dt>Last online</dt><dd>{{ $user->last_seen_at?->format('j M Y, g:i a') ?? 'Never' }}</dd>
        <dt>Email updates</dt><dd>{{ $user->marketing_opt_in ? 'Agreed' : 'Not agreed' }}</dd>
      </dl>
    </aside>
  </div>
@else
  <div class="adm-cols">
    <section class="card card--flush"><div class="card__head"><h2>What {{ $user->first_name }} did</h2></div>
      @if ($activities->isEmpty())<x-empty icon="bi-clock-history" title="Nothing yet" text="Logins, bids, projects and work appear here." />@else<x-admin.activities :entries="$activities" />{{ $activities->links() }}@endif
    </section>
    <aside class="card"><h2 class="card-title tag-title">What admins changed</h2><x-admin.history :entries="$history" none="No admin has changed this account." /></aside>
  </div>
@endif
<x-admin.modal id="suspend" title="Suspend this account" :action="route('admin.users.suspend', $user)" submit="Suspend account" danger>
  <p class="text-muted mb-0">{{ $user->full_name }} will be logged out and the public profile will be hidden. You can reactivate the account at any time.</p>
  <div class="field"><label class="label" for="reason">Reason (only admins see this) <span class="req">*</span></label><textarea class="textarea" id="reason" name="reason" rows="3" minlength="5" maxlength="500" required></textarea></div>
</x-admin.modal>
@endsection
