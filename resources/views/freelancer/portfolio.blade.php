@extends('layouts.app')
@section('title', "{$item->title} — {$user->full_name}")
@section('description', \App\Support\RichText::excerpt($item->description, 155) ?: "A project by {$user->full_name}, {$profile->title}.")
@php
  \App\Support\Seo::with([
      'title' => $item->title, 'name' => $user->full_name,
      'about' => \App\Support\RichText::excerpt($item->description, 155) ?: "A project by {$user->full_name}, {$profile->title}.",
  ], $item->cover_url);
  $me = auth('web')->user();
  $url = route('freelancers.portfolio', [$user->slug, $item->id]);
  $published = $item->created_at?->format('j M Y');
@endphp
@section('content')
<section class="fl-wrap">
  <div class="container">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('find-talent') }}">Find Talent</a><i class="bi bi-chevron-right"></i><a href="{{ $user->profile_url }}">{{ $user->full_name }}</a><i class="bi bi-chevron-right"></i><a href="{{ $user->profile_url }}#portfolio">Portfolio</a><i class="bi bi-chevron-right"></i><span aria-current="page">{{ $item->title }}</span></nav>
    @if (session('status'))<x-note>{{ session('status') }}</x-note>@endif
    @if ($own)
      <div class="note mb-6"><i class="bi bi-eye"></i><div>This is how clients see this project. <a href="{{ route('freelancer.profile.portfolio.edit', $item->id) }}">Edit project</a> · <a href="{{ route('freelancer.profile.portfolio.create') }}">Add another project</a> · <a href="{{ route('freelancer.profile.edit') }}#sec-portfolio">Back to edit profile</a></div></div>
    @endif
    <article class="fl-work">
      <div class="fl-work__info">
        <div class="card">
          <h1 class="break-anywhere">{{ $item->title }}</h1>
          @if ($item->role)<p class="fl-work__role"><span>My role</span>{{ $item->role }}</p>@endif
          @if ($item->description)<h2>Project description</h2><x-rich :value="$item->description" data-more="420" />@endif
          @if ($item->skills)<h2>Skills and deliverables</h2><div class="fl-skills">@foreach ($item->skills as $skill)<span class="chip chip--sm">{{ $skill }}</span>@endforeach</div>@endif
          @if ($item->url)<a class="btn btn-outline btn-block mt-6" href="{{ $item->url }}" target="_blank" rel="noopener noreferrer nofollow">Open the project <i class="bi bi-box-arrow-up-right"></i></a>@endif
          @if ($published)<p class="help mt-6 mb-0">Published on {{ $published }}</p>@endif
        </div>
        <div class="card">
          <a class="fl-mini" href="{{ $user->profile_url }}"><x-avatar :user="$user" /><div><strong>{{ $user->full_name }}</strong><small>{{ $profile->title }}</small></div></a>
          <a class="btn btn-primary btn-block mt-4" href="{{ $user->profile_url }}">View full profile</a>
          <div class="mt-6"><x-copy-link label="Link to this project" :url="$url" /></div>
          @unless ($own)<a class="fl-work__report" href="{{ route('contact', ['subject' => 'Report a portfolio project', 'about' => $url]) }}"><i class="bi bi-flag"></i>Report an issue</a>@endunless
        </div>
      </div>
      <div class="fl-work__pics">
        @forelse ($item->image_urls as $image)
          <a href="{{ $image }}" target="_blank" rel="noopener"><img src="{{ $image }}" alt="{{ $item->title }}, picture {{ $loop->iteration }}" @if (! $loop->first) loading="lazy" @endif></a>
        @empty
          <div class="card"><x-empty icon="bi-images" title="No pictures" text="{{ $item->url ? 'Open the project with the button on this page.' : 'This project has no pictures.' }}" /></div>
        @endforelse
      </div>
    </article>
    @if ($previous || $next)
      <nav class="fl-work__nav" aria-label="More projects">
        @if ($previous)<a href="{{ route('freelancers.portfolio', [$user->slug, $previous->id]) }}"><i class="bi bi-arrow-left"></i><span><small>Previous project</small>{{ $previous->title }}</span></a>@endif
        @if ($next)<a class="is-next" href="{{ route('freelancers.portfolio', [$user->slug, $next->id]) }}"><span><small>Next project</small>{{ $next->title }}</span><i class="bi bi-arrow-right"></i></a>@endif
      </nav>
    @endif
  </div>
</section>
@endsection
