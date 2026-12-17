@extends('layouts.site')
@section('title', 'Terms & Conditions')
@section('content')
    <section class="page-header">
      <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><i class="bi bi-chevron-right"></i><span aria-current="page">Terms &amp; Conditions</span></nav>
        <h1>Terms &amp; Conditions</h1>
        <p>Last updated by the Information Department, Government of Sindh.</p>
      </div>
    </section>
    <section class="section--sm">
      <div class="container split split--aside">
        <nav class="card toc" aria-label="On this page">
          <a href="#s1">1. Purpose of the Platform</a>
          <a href="#s2">2. Data Submission and Verification</a>
          <a href="#s3">3. Responsibility for Misleading Information</a>
          <a href="#s4">4. Free Usage and No Commissions</a>
          <a href="#s5">5. Data Usage Policy</a>
          <a href="#s6">6. User Agreement</a>
          <a href="#s7">7. Modification of Terms</a>
          <a href="#s8">8. Contact Information</a>
        </nav>
        <article class="card prose legal">
          <p class="lead">Welcome to iWork4Sindh, a job portal owned and operated by the Information Department, Government of Sindh. By using this platform, you agree to the following terms and conditions. If you do not agree, please refrain from using the platform.</p>
          <h3 id="s1">1. Purpose of the Platform</h3>
          <ul><li>iWork4Sindh is designed to connect job seekers with employers in the public, private, and freelance sectors.</li><li>The platform does not charge any fees from employers or job seekers at any level. It is entirely free to use.</li></ul>
          <h3 id="s2">2. Data Submission and Verification</h3>
          <ul><li>Candidates and employers are required to provide accurate and truthful information.</li><li>All data submitted by candidates and employers is verified by the internal team; however, iWork4Sindh does not edit, modify, or alter any data provided by users.</li><li>It is the sole responsibility of candidates and employers to cross-verify the authenticity of the provided data through original documentation, verification systems, or other official sources.</li><li>iWork4Sindh does not guarantee the accuracy, completeness, or legitimacy of any information provided by candidates or employers.</li></ul>
          <h3 id="s3">3. Responsibility for Misleading Information</h3>
          <ul><li>If any candidate or employer provides false, misleading, or incorrect information, they will be fully responsible for any consequences that arise.</li><li>iWork4Sindh and the Information Department, Government of Sindh, shall not be held liable for any damages or losses caused by inaccurate or fraudulent information submitted by users.</li></ul>
          <h3 id="s4">4. Free Usage and No Commissions</h3>
          <ul><li>iWork4Sindh is a 100% free platform.</li><li>The platform does not charge any commission, subscription, or service fees at any stage.</li></ul>
          <h3 id="s5">5. Data Usage Policy</h3>
          <ul><li>Any data collected through iWork4Sindh will be used solely for the fair improvement of the platform.</li><li>The platform will not sell, distribute, or misuse any user data for commercial purposes.</li></ul>
          <h3 id="s6">6. User Agreement</h3>
          <ul><li>By using iWork4Sindh, candidates and employers agree to adhere to these terms and conditions.</li><li>Any violation of these terms may result in temporary or permanent suspension from the platform.</li></ul>
          <h3 id="s7">7. Modification of Terms</h3>
          <ul><li>iWork4Sindh reserves the right to update or modify these terms and conditions at any time without prior notice.</li><li>Users are encouraged to review these terms periodically to stay informed about any changes.</li></ul>
          <h3 id="s8">8. Contact Information</h3>
          <p>For any queries or concerns regarding these terms and conditions, please contact the Information Department, Government of Sindh through the official communication channels provided on the iWork4Sindh platform.</p>
          <div class="note mt-8"><i class="bi bi-info-circle"></i><div>By continuing to use iWork4Sindh, you acknowledge that you have read, understood, and agreed to these terms and conditions.</div></div>
        </article>
      </div>
    </section>
  
@endsection
