@extends('layouts.app')
@section('title', 'Saved talent')
@section('content')
<section class="fl-wrap">
  <div class="container">
    <div class="fl-page-head"><div><h1>Saved talent</h1><p>Freelancers you bookmarked to invite later.</p></div><a class="btn btn-outline btn-sm" href="{{ route('find-talent') }}"><i class="bi bi-search"></i>Search talent</a></div>
    @if ($profiles->isEmpty())
      <div class="card"><x-empty icon="bi-heart" title="Nothing saved yet" text="Press the heart on a freelancer to keep them here."><a class="btn btn-primary btn-sm" href="{{ route('find-talent') }}">Search talent</a></x-empty></div>
    @else
      <div class="grid grid-3">@foreach ($profiles as $profile)<x-freelancer-card :profile="$profile" heading="h2" />@endforeach</div>
      {{ $profiles->links() }}
    @endif
  </div>
</section>
@endsection
