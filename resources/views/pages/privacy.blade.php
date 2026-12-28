@extends('layouts.site')
@section('title', 'Privacy Policy')
@section('content')
    <section class="page-header">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><i class="bi bi-chevron-right"></i><span aria-current="page">Privacy Policy</span></nav>
        <h1>Privacy Policy</h1>
        <p>Last updated by the {{ site('owner') }}.</p>
      </div>
    </section>
    <section class="section--sm">
      <x-legal key="privacy" />
    </section>
@endsection
