@extends('layouts.admin')
@section('title', 'Dashboard')
@section('subtitle', now()->format('l, j F Y'))
@php
  // Y axis: whole numbers, about four steps
  $peak = max(1, $signups->max(fn ($day) => $day['freelancers'] + $day['clients']));
  $raw = $peak / 4;
  $power = 10 ** floor(log10(max($raw, 1)));
  $step = max(1, (int) (collect([1, 2, 5, 10])->first(fn ($n) => $n * $power >= $raw) * $power));
  $top = $step * (int) ceil($peak / $step);
  $difference = $recent - $previous;
  $busiest = max(1, $categories->max('freelancers_count'));
@endphp
@section('content')
<div class="kpis">
  @foreach ([
    ['bi-people', $total, 'All users', number_format($freelancers).' '.Str::plural('freelancer', $freelancers).' · '.number_format($clients).' '.Str::plural('client', $clients)],
    ['bi-person-plus', $recent, 'New users in 30 days', ($difference > 0 ? '+' : '').number_format($difference).' vs previous 30 days'],
    ['bi-megaphone', $openProjects, 'Open projects', number_format($newProjects).' new in 30 days · '.number_format($allProjects).' in all'],
    ['bi-kanban', $activeContracts, 'Contracts in progress', number_format($endedContracts).' ended · '.number_format($newProposals).' '.Str::plural('proposal', $newProposals).' in 30 days'],
  ] as [$icon, $value, $label, $note])
    <div class="card kpi"><span class="icon-box"><i class="bi {{ $icon }}"></i></span><div><strong>{{ number_format($value) }}</strong><span>{{ $label }}</span>@if ($note)<span class="adm-delta">{{ $note }}</span>@endif</div></div>
  @endforeach
</div>
<div class="adm-todo">
  @foreach ($todo as [$label, $count, $icon, $url])<a href="{{ $url }}"><i class="bi {{ $icon }}"></i>{{ $label }}<b>{{ number_format($count) }}</b></a>@endforeach
</div>
<div class="adm-cols" style="margin-bottom:var(--s-6)">
  <section class="card">
    <h2 class="card-title">New sign-ups per day</h2>
    <div class="chart">
      <div class="chart__legend"><span><i class="chart__key chart__key--freelancers"></i>Freelancers</span><span><i class="chart__key chart__key--clients"></i>Clients</span></div>
      <div class="chart__area">
        <div class="chart__plot">
          @for ($tick = $step; $tick <= $top; $tick += $step)<div class="chart__line" style="bottom:{{ 100 * $tick / $top }}%"><span>{{ number_format($tick) }}</span></div>@endfor
          @foreach ($signups as $day)
            <div class="chart__col" tabindex="0" role="img" aria-label="{{ $day['date']->format('j M') }}: {{ $day['freelancers'] }} freelancers, {{ $day['clients'] }} clients" data-label="{{ $day['date']->format('D, j M') }}" data-values="{{ json_encode([['freelancers', $day['freelancers'], 'freelancers'], ['clients', $day['clients'], 'clients']]) }}">
              @if ($day['clients'])<i class="chart__bar--clients" style="height:{{ 100 * $day['clients'] / $top }}%"></i>@endif
              @if ($day['freelancers'])<i class="chart__bar--freelancers" style="height:{{ 100 * $day['freelancers'] / $top }}%"></i>@endif
            </div>
          @endforeach
        </div>
        <div class="chart__x" aria-hidden="true">@foreach ($signups as $day)<span>{{ $loop->index % 7 === 1 ? $day['date']->format('j M') : '' }}</span>@endforeach</div>
      </div>
      <div class="chart__tip" hidden></div>
    </div>
    <details class="chart-table"><summary>Show as table</summary><div class="table-wrap"><table class="table"><thead><tr><th>Day</th><th class="num">Freelancers</th><th class="num">Clients</th></tr></thead><tbody>
      @foreach ($signups->reverse() as $day)<tr><td>{{ $day['date']->format('D, j M Y') }}</td><td class="num">{{ $day['freelancers'] }}</td><td class="num">{{ $day['clients'] }}</td></tr>@endforeach
    </tbody></table></div></details>
  </section>
  <section class="card">
    <h2 class="card-title">Freelancers by category</h2>
    <ul class="hbars">
      @foreach ($categories as $category)<li><span>{{ $category->name }}</span><b>{{ number_format($category->freelancers_count) }}</b><div>@if ($category->freelancers_count)<i style="width:{{ 100 * $category->freelancers_count / $busiest }}%"></i>@endif</div></li>@endforeach
    </ul>
  </section>
</div>
<div class="adm-grid adm-grid--3">
  <section class="card card--flush"><div class="card__head"><h2>Latest projects</h2><a class="link-arrow" href="{{ route('admin.projects.index') }}">All projects <i class="bi bi-arrow-right"></i></a></div>
    @forelse ($latestProjects as $project)
      <a class="adm-mini" href="{{ route('admin.projects.show', $project) }}"><div><strong>{{ $project->title }}</strong><small>{{ $project->client->display_name }} · {{ \App\Models\Project::STATUSES[$project->status] }}</small></div><time datetime="{{ $project->created_at->toIso8601String() }}">{{ $project->created_at->diffForHumans(short: true) }}</time></a>
    @empty<x-empty icon="bi-megaphone" title="No projects yet" />@endforelse
  </section>
  <section class="card card--flush"><div class="card__head"><h2>Latest users</h2><a class="link-arrow" href="{{ route('admin.users.index') }}">All users <i class="bi bi-arrow-right"></i></a></div>
    @forelse ($latestUsers as $user)
      <a class="adm-mini" href="{{ route('admin.users.show', $user) }}"><x-avatar :user="$user" size="sm" /><div><strong>{{ $user->display_name }}</strong><small>{{ ucfirst($user->role) }} · {{ $user->location ?: 'No location' }}</small></div><time datetime="{{ $user->created_at->toIso8601String() }}">{{ $user->created_at->diffForHumans(short: true) }}</time></a>
    @empty<x-empty icon="bi-people" title="No users yet" />@endforelse
  </section>
  <section class="card card--flush"><div class="card__head"><h2>Latest messages</h2><a class="link-arrow" href="{{ route('admin.messages.index') }}">All messages <i class="bi bi-arrow-right"></i></a></div>
    @forelse ($latestMessages as $message)
      <a class="adm-mini" href="{{ route('admin.messages.show', $message) }}"><div><strong>{{ $message->subject }}</strong><small>{{ $message->name }} · {{ \App\Models\ContactMessage::STATUSES[$message->status] }}</small></div><time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->diffForHumans(short: true) }}</time></a>
    @empty<x-empty icon="bi-envelope" title="No messages yet" text="Messages from the contact page appear here." />@endforelse
  </section>
</div>
@endsection
