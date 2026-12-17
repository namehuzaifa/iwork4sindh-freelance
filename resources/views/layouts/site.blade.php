{{-- Information pages (contact, FAQ, privacy, terms) --}}
@extends('layouts.base')
@section('body')
  @include('partials.site-header')
  <main>
    @yield('content')
  </main>
  @include('partials.site-footer')
@endsection
