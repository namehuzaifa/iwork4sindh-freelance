@extends('layouts.app')
@section('title', 'Contracts')
@php $me = auth()->user(); @endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <div class="fl-page-head"><div><h1>Contracts</h1><p>{{ $me->isClient() ? 'Freelancers you hired and the terms you agreed.' : 'Projects you were hired for and the terms you agreed.' }}</p></div></div>
    @foreach (['active' => 'In progress', 'ended' => 'Ended'] as $group => $heading)
      @continue($group === 'ended' && ! isset($contracts['ended']))
      <div class="card card--flush mb-6"><div class="card__head"><h2>{{ $heading }}</h2></div>
        @forelse ($contracts[$group] ?? [] as $contract)
          @include('contracts._row')
        @empty
          <x-empty icon="bi-kanban" title="No contracts in progress" :text="$me->isClient() ? 'A contract starts when a freelancer accepts your offer.' : 'A contract starts when you accept a client’s offer.'">
            <a class="btn btn-outline btn-sm" href="{{ route($me->isClient() ? 'find-talent' : 'find-work') }}">{{ $me->isClient() ? 'Find talent' : 'Find work' }}</a>
          </x-empty>
        @endforelse
      </div>
    @endforeach
  </div>
</section>
@endsection
