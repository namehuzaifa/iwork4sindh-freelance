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
          <h2>Discover the Latest Govt Jobs and Career Paths in Pakistan</h2>
          <p>We at iWork4Sindh are dedicated to assisting job seekers in locating suitable openings and establishing prosperous careers. Our platform, created by the Government of Sindh’s Information Department, offers free access to thousands of jobs in Pakistan, including the most recent government and private sector openings.</p>
          <p>We value openness. There are no hidden fees or subscriptions — just a dependable, quick, and easily navigable job portal that links employers and job seekers. By giving us your opinions and recommendations, you help us keep creating a platform that genuinely empowers young people in Sindh and beyond.</p>
          <div class="contact-tiles mt-8">
            <a class="card card-hover contact-tile" href="tel:021-99336078"><span class="icon-box"><i class="bi bi-telephone"></i></span><div><strong>Call us</strong><span>021-99336078</span></div></a>
            <a class="card card-hover contact-tile" href="https://wa.me/923268036829" target="_blank" rel="noopener"><span class="icon-box icon-box--green"><i class="bi bi-whatsapp"></i></span><div><strong>WhatsApp</strong><span>Chat with us</span></div></a>
            <div class="card contact-tile"><span class="icon-box"><i class="bi bi-bank"></i></span><div><strong>Information Department</strong><span>Government of Sindh</span></div></div>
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
