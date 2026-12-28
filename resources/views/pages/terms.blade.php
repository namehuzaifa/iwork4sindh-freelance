@extends('layouts.site')
@section('title', 'Terms & Conditions')
@section('content')
    <section class="page-header">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><i class="bi bi-chevron-right"></i><span aria-current="page">Terms &amp; Conditions</span></nav>
        <h1>Terms &amp; Conditions</h1>
        <p>Last updated by the {{ site('owner') }}.</p>
      </div>
    </section>
    <section class="section--sm">
      <x-legal key="terms" />
    </section>
@endsection
