@extends('layouts.app')
@section('title', 'Saved projects')
@section('content')
<section class="fl-wrap">
  <div class="container">
    <div class="fl-page-head"><div><h1>Saved projects</h1><p>Projects you saved for later.</p></div><a class="btn btn-outline btn-sm" href="{{ route('find-work') }}"><i class="bi bi-search"></i>Find work</a></div>
    @if ($projects->isEmpty())
      <div class="card"><x-empty icon="bi-heart" title="No saved projects yet" text="Press the heart on a project to keep it here."><a class="btn btn-primary btn-sm" href="{{ route('find-work') }}">Browse projects</a></x-empty></div>
    @else
      <div class="fl-feed">@foreach ($projects as $project)<x-project-card :project="$project" heading="h2" />@endforeach</div>
      {{ $projects->links() }}
    @endif
  </div>
</section>
@endsection
