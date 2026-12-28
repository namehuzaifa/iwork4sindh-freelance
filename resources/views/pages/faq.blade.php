@extends('layouts.site')
@section('title', 'FAQ')
@section('content')
    <section class="page-header">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><i class="bi bi-chevron-right"></i><span aria-current="page">FAQ</span></nav>
        <h1>Frequently Asked Questions</h1>
        <p>Everything you need to know about using {{ site('name') }}.</p>
      </div>
    </section>
    <section class="section">
      <div class="container split split--aside">
        <aside class="card toc faq-help">
          <span class="icon-box"><i class="bi bi-question-circle"></i></span>
          <h3 class="mt-4">Still have questions?</h3>
          <p class="text-muted">Can’t find the answer you’re looking for? Our team is happy to help.</p>
          <a class="btn btn-primary btn-block" href="{{ route('contact') }}">Contact us</a>
          @if (site('phone'))<a class="btn btn-outline btn-block mt-4" href="tel:{{ site('phone') }}"><i class="bi bi-telephone"></i>{{ site('phone') }}</a>@endif
        </aside>
        <div class="accordion">
          @foreach (site('faq') as $item)
            <details class="acc reveal" @if ($loop->first) open @endif>
              <summary>{{ $item['q'] }}</summary>
              <div class="acc__body">{!! \App\Support\RichText::html($item['a']) !!}</div>
            </details>
          @endforeach
        </div>
      </div>
    </section>
  
@endsection
