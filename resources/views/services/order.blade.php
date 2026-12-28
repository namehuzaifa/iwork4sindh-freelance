@extends('layouts.app')
@section('title', 'Order a service')
@php $profile = $seller->freelancerProfile; @endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ $seller->profile_url }}">{{ $seller->full_name }}</a><i class="bi bi-chevron-right"></i><a href="{{ $service->url }}">{{ Str::limit($service->title, 50) }}</a><i class="bi bi-chevron-right"></i><span aria-current="page">Your order</span></nav>
    <div class="fl-page-head"><div><h1>Your order</h1><p class="break-anywhere">{{ $service->title }}, by {{ $seller->full_name }}</p></div></div>
    <div class="fl-layout fl-layout--right">
      <form method="post" action="{{ route('services.order.store', $service->slug) }}" enctype="multipart/form-data" data-once data-keep>
        @csrf
        <div class="card form-section">
          <div class="form-section__head"><span class="icon-box icon-box--green"><i class="bi bi-box-seam"></i></span><div><h2>Package</h2><p>Fixed price, in {{ config("marketplace.currencies.{$service->currency}.label") }}.</p></div></div>
          <div class="field"><div @class(['fl-choice', 'fl-choice--2' => count($service->packages) === 2, 'fl-choice--1' => count($service->packages) === 1])>
            @foreach ($service->packages as $i => $package)
              <label><input type="radio" name="package" value="{{ $i }}" required @checked($i === $chosen)><span class="fl-choice__box"><strong>{{ $package['name'] }}</strong><b class="fl-amount fl-amount--lg">{{ $service->priceOf($package) }}</b><span>{{ $package['description'] }}</span><x-package-details :package="$package" /></span></label>
            @endforeach
          </div></div>
        </div>
        <div class="card form-section">
          <div class="form-section__head"><span class="icon-box"><i class="bi bi-pencil-square"></i></span><div><h2>Tell {{ $seller->first_name }} what you need</h2><p>The clearer it is, the better the result.</p></div></div>
          @if ($service->needs)<div class="note mb-6"><i class="bi bi-list-check"></i><div><strong>{{ $seller->first_name }} asks for:</strong><x-rich class="rich--sm mt-2" :value="$service->needs" /></div></div>@endif
          <div class="form-stack">
            <div class="field"><label class="label" for="brief">Your brief <span class="req">*</span></label><textarea class="textarea" id="brief" name="brief" rows="8" maxlength="5000" data-editor data-required="Please tell {{ $seller->first_name }} what you need." placeholder="What is it for? What do you like? What must be in it?">{{ old('brief') }}</textarea><span class="help">At least 30 characters. Only {{ $seller->first_name }} can read it.</span></div>
            <div class="field"><span class="label">Files <span class="help">(optional)</span></span><x-file-drop id="orderFiles" title="Add a logo, photos or an example" /></div>
          </div>
        </div>
        <div class="form-actions"><a class="btn btn-ghost" href="{{ $service->url }}">Cancel</a><button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-send"></i>Send order to {{ $seller->first_name }}</button></div>
      </form>
      <aside class="fl-side">
        <div class="card">
          <div class="fl-mini mb-4"><x-avatar :user="$seller" /><div><strong>{{ $seller->full_name }}</strong><small>{{ $profile->title }}</small></div></div>
          <x-freelancer-stats :profile="$profile" :rate="false" />
        </div>
        <div class="card"><h2 class="card-title tag-title">What happens next</h2>
          <ol class="fl-next">
            <li><strong>{{ $seller->first_name }} answers</strong><span>and confirms the price and the date for your brief.</span></li>
            <li><strong>You accept</strong><span>and both sides sign the undertaking. The contract starts and the chat opens.</span></li>
            <li><strong>You get the work</strong><span>check it, ask for changes or approve it, and leave a review.</span></li>
          </ol>
          <p class="fl-nofee mb-0"><i class="bi bi-shield-check"></i><span><b>No platform fee, nothing to pay now.</b> You and {{ $seller->first_name }} agree on the payment directly.</span></p>
        </div>
      </aside>
    </div>
  </div>
</section>
@endsection
