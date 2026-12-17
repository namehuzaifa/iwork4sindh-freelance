{{-- Log in, sign up and password pages: same header without the menu. --}}
@extends('layouts.base')
@section('body')
  @include('partials.header', ['minimal' => true])
  <main>
    <section class="fl-auth">
      <div class="card fl-auth__card @yield('card-class')">
        @yield('content')
      </div>
    </section>
  </main>
  @include('partials.footer')
@endsection
