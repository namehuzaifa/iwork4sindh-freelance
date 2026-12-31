@extends('layouts.admin')
@section('title', $q === '' ? 'Search' : 'Results for “'.$q.'”')
@section('content')
@if ($q === '')
  <div class="card"><x-empty icon="bi-search" title="What are you looking for?" text="Type a name, email, phone number, project title or contract number in the box at the top." /></div>
@elseif ($users->isEmpty() && $projects->isEmpty() && $contracts->isEmpty() && $bids->isEmpty())
  <div class="card"><x-empty icon="bi-search" title="Nothing found" text="Check the spelling or try a shorter word." /></div>
@else
  <div class="adm-grid">
    @if ($users->isNotEmpty())<section class="card card--flush"><div class="card__head"><h2>People</h2><span class="row"><a class="link-arrow" href="{{ route('admin.freelancers', ['q' => $q]) }}">Freelancers <i class="bi bi-arrow-right"></i></a><a class="link-arrow" href="{{ route('admin.clients', ['q' => $q]) }}">Clients <i class="bi bi-arrow-right"></i></a></span></div>
      @foreach ($users as $user)<a class="adm-mini" href="{{ route('admin.users.show', $user) }}"><x-avatar :user="$user" size="sm" /><div><strong>{{ $user->display_name }}</strong><small>{{ ucfirst($user->role) }} · {{ $user->email }}</small></div></a>@endforeach</section>@endif
    @if ($projects->isNotEmpty())<section class="card card--flush"><div class="card__head"><h2>Projects</h2><a class="link-arrow" href="{{ route('admin.projects.index', ['q' => $q]) }}">All <i class="bi bi-arrow-right"></i></a></div>
      @foreach ($projects as $project)<a class="adm-mini" href="{{ route('admin.projects.show', $project) }}"><i class="bi bi-megaphone"></i><div><strong>{{ $project->title }}</strong><small>{{ $project->client->display_name }} · {{ \App\Models\Project::STATUSES[$project->status] }}</small></div></a>@endforeach</section>@endif
    @if ($contracts->isNotEmpty())<section class="card card--flush"><div class="card__head"><h2>Contracts</h2><a class="link-arrow" href="{{ route('admin.contracts.index', ['q' => $q]) }}">All <i class="bi bi-arrow-right"></i></a></div>
      @foreach ($contracts as $contract)<a class="adm-mini" href="{{ route('admin.contracts.show', $contract) }}"><i class="bi bi-kanban"></i><div><strong>#{{ $contract->id }} {{ $contract->title }}</strong><small>{{ $contract->client->display_name }} and {{ $contract->freelancer->full_name }} · {{ $contract->status_label }}</small></div></a>@endforeach</section>@endif
    @if ($bids->isNotEmpty())<section class="card card--flush"><div class="card__head"><h2>Bids</h2><a class="link-arrow" href="{{ route('admin.bids.index', ['q' => $q]) }}">All <i class="bi bi-arrow-right"></i></a></div>
      @foreach ($bids as $bid)<a class="adm-mini" href="{{ route('admin.bids.show', $bid) }}"><i class="bi bi-send"></i><div><strong>{{ $bid->freelancer->full_name }} · {{ $bid->amount_label }}</strong><small>{{ $bid->project->title }}</small></div></a>@endforeach</section>@endif
  </div>
@endif
@endsection
