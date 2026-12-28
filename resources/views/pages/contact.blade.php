@extends('layouts.site')
@section('title', 'Contact Us')
@php
  // "Report an issue" links fill in what the message is about; only pages of this site
  $subject = is_string(request('subject')) ? Str::limit(request('subject'), 150, '') : '';
  $about = is_string(request('about')) && Str::startsWith(request('about'), url('/').'/') ? Str::limit(request('about'), 300, '') : '';
@endphp
@section('content')
    <section class="page-header">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><i class="bi bi-chevron-right"></i><span aria-current="page">Contact</span></nav>
        <h1>Contact Us</h1>
        <p>We value your opinions — reach out with questions, feedback or suggestions.</p>
      </div>
    </section>
    <section class="section">
      <div class="container split split--top">
        <div>
          <div class="eyebrow">Who we are</div>
          @if (site('contact_title'))<h2>{{ site('contact_title') }}</h2>@endif
          {!! \App\Support\RichText::html(site('contact_text')) !!}
          <div class="contact-tiles mt-8">
            @if (site('phone'))<a class="card card-hover contact-tile" href="tel:{{ site('phone') }}"><span class="icon-box"><i class="bi bi-telephone"></i></span><div><strong>Call us</strong><span>{{ site('phone') }}</span></div></a>@endif
            @if (site('whatsapp'))<a class="card card-hover contact-tile" href="{{ site('whatsapp') }}" target="_blank" rel="noopener"><span class="icon-box icon-box--green"><i class="bi bi-whatsapp"></i></span><div><strong>WhatsApp</strong><span>Chat with us</span></div></a>@endif
            @if (site('contact_email'))<a class="card card-hover contact-tile" href="mailto:{{ site('contact_email') }}"><span class="icon-box"><i class="bi bi-envelope"></i></span><div><strong>Email</strong><span class="break-anywhere">{{ site('contact_email') }}</span></div></a>@endif
            @if (site('address') || site('owner'))<div class="card contact-tile"><span class="icon-box"><i class="bi bi-bank"></i></span><div>@if (site('address'))<strong>Office</strong><span class="pre-line">{{ site('address') }}</span>@else<strong>{{ Str::before(site('owner'), ', ') }}</strong><span>{{ Str::contains(site('owner'), ', ') ? Str::after(site('owner'), ', ') : '' }}</span>@endif</div></div>@endif
          </div>
        </div>
        <div class="card form-section">
          <div class="form-section__head"><span class="icon-box"><i class="bi bi-envelope"></i></span><div><h2>Get In Touch</h2><p>We usually reply within 1–2 working days.</p></div></div>
          @if (session('status'))
            <p class="form-success" role="status"><i class="bi bi-check-circle-fill"></i> {{ session('status') }}</p>
          @endif
          <form class="form-stack" method="post" action="{{ route('contact.store') }}" data-once>
            @csrf
            <div class="hp-field" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
            <div class="form-grid">
              <div class="field"><label class="label" for="cName">Name <span class="req">*</span></label><input class="input" id="cName" name="name" value="{{ old('name', auth()->user()?->full_name) }}" maxlength="120" autocomplete="name" required><x-error for="name" /></div>
              <div class="field"><label class="label" for="cEmail">Email <span class="req">*</span></label><input class="input" id="cEmail" name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email" required><x-error for="email" /></div>
            </div>
            <div class="field"><label class="label" for="cSubject">Subject <span class="req">*</span></label><input class="input" id="cSubject" name="subject" value="{{ old('subject', $subject) }}" maxlength="160" required><x-error for="subject" /></div>
            <div class="field"><label class="label" for="cMsg">Message <span class="req">*</span></label><textarea class="textarea" id="cMsg" name="message" rows="6" minlength="10" maxlength="5000" required>{{ old('message', $about ? "Page: {$about}\n\n" : '') }}</textarea><x-error for="message" /></div>
            <button class="btn btn-primary btn-lg" type="submit">Send Message <i class="bi bi-send"></i></button>
          </form>
        </div>
      </div>
    </section>
  
@endsection
