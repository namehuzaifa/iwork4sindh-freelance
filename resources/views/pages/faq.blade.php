@extends('layouts.site')
@section('title', 'FAQ')
@section('content')
    <section class="page-header">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><i class="bi bi-chevron-right"></i><span aria-current="page">FAQ</span></nav>
        <h1>Frequently Asked Questions</h1>
        <p>Everything you need to know about using iWork4Sindh.</p>
      </div>
    </section>
    <section class="section">
      <div class="container split split--aside">
        <aside class="card toc faq-help">
          <span class="icon-box"><i class="bi bi-question-circle"></i></span>
          <h3 class="mt-4">Still have questions?</h3>
          <p class="text-muted">Can’t find the answer you’re looking for? Our team is happy to help.</p>
          <a class="btn btn-primary btn-block" href="{{ route('contact') }}">Contact us</a>
          <a class="btn btn-outline btn-block mt-4" href="tel:021-99336078"><i class="bi bi-telephone"></i>021-99336078</a>
        </aside>
        <div class="accordion">
          <details class="acc reveal" open>
            <summary>What is iWork4Sindh?</summary>
            <div class="acc__body"><p class="mb-0">iWork4Sindh is a free job portal and professional networking platform designed to connect job seekers with private and government job opportunities. It also offers skill development through short courses to help the youth of Sindh progress and grow professionally.</p></div>
          </details>
          <details class="acc reveal">
            <summary>Who can use iWork4Sindh?</summary>
            <div class="acc__body"><p class="mb-0">The platform is open to all job seekers, job providers, fresh graduates, young professionals, and employers looking to hire talented individuals.</p></div>
          </details>
          <details class="acc reveal">
            <summary>Is iWork4Sindh free to use?</summary>
            <div class="acc__body"><p class="mb-0">Yes, iWork4Sindh is completely free for job seekers and job providers. There are no hidden charges for posting jobs, applying for jobs, or using any features of the platform.</p></div>
          </details>
          <details class="acc reveal">
            <summary>How can I register as a job seeker?</summary>
            <div class="acc__body"><p class="mb-0">Click on the “Sign Up” button, select “Candidate,” and fill in your details, such as your name, email, phone number, and password. Once registered, you can create your profile and upload your resume.</p></div>
          </details>
          <details class="acc reveal">
            <summary>What types of jobs are available on iWork4Sindh?</summary>
            <div class="acc__body"><p class="mb-0">The platform features private and government job listings across various industries, including IT, education, healthcare, engineering, marketing, and more.</p></div>
          </details>
          <details class="acc reveal">
            <summary>Can I apply for government jobs through iWork4Sindh?</summary>
            <div class="acc__body"><p class="mb-0">Yes, iWork4Sindh provides early access to government job listings, ensuring you have ample time to apply.</p></div>
          </details>
          <details class="acc reveal">
            <summary>How do I apply for a job?</summary>
            <div class="acc__body"><p class="mb-0">After registering, log in to your account, browse the job listings, and click on the “Apply” button for the job you’re interested in. Follow the application instructions provided in the job description.</p></div>
          </details>
          <details class="acc reveal">
            <summary>How can I delete my iWork4Sindh account?</summary>
            <div class="acc__body"><ol><li>Click on the “Sign In” button found in the menu.</li><li>Log in using your username and password.</li><li>After logging in, you will land on the dashboard.</li><li>On the left tab, click on “Settings”.</li><li>Open “Account Settings”.</li><li>Scroll to the bottom of the page and click on “Close Account”.</li></ol></div>
          </details>
        </div>
      </div>
    </section>
  
@endsection
