@extends('layouts.app')
@section('title', "{$user->full_name} — {$profile->title}")
@section('description', Str::limit($profile->overview, 155))
@section('content')
<section class="fl-wrap">
  <div class="container">
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('home') }}">Freelancing</a><i class="bi bi-chevron-right"></i><a href="{{ route('find-talent') }}">Find Talent</a><i class="bi bi-chevron-right"></i><span aria-current="page">{{ $user->full_name }}</span></nav>
    @if ($own)<div class="note mb-6"><i class="bi bi-eye"></i><div>This is how clients see your profile. <a href="{{ route('freelancer.profile.edit') }}">Edit profile</a></div></div>@endif
    <div class="card mb-6">
      <div class="fl-profile-head">
        <div class="fl-profile-head__ava"><x-avatar :user="$user" size="xl" />@if ($user->isOnline())<span class="fl-online" title="Online now" aria-label="Online now"></span>@endif</div>
        <div class="fl-profile-head__info">
          <h1>{{ $user->full_name }}</h1>
          <p class="fl-profile-head__title"><span>{{ $profile->title }}</span></p>
          <ul class="fl-meta">
            <li><i class="bi bi-geo-alt"></i><span>{{ $user->location }}</span></li>
            <li><i class="bi bi-clock"></i><span>{{ $profile->availability_label }}</span></li>
            <li><i class="bi bi-calendar3"></i><span>Member since {{ $user->created_at->format('M Y') }}</span></li>
            @if ($user->isOnline())<li class="fl-online-label"><span class="fl-online"></span>Online now</li>@endif
          </ul>
          @if ($profile->schedule_label)<p class="fl-schedule">Usually online: {{ $profile->schedule_label }}</p>@endif
        </div>
        <div class="job-hero__actions">
          @if ($own)
            <a class="btn btn-primary" href="{{ route('freelancer.profile.edit') }}"><i class="bi bi-pencil"></i>Edit profile</a>
          @elseif (auth()->guest())
            <a class="btn btn-primary" href="{{ route('signup', ['role' => 'client']) }}">Sign up to hire</a>
          @endif
        </div>
      </div>
      <div class="fl-profile-stats mt-6">
        <div><strong>{{ \App\Support\Money::format($profile->hourly_rate, $profile->rate_currency) }}/hr</strong><span>Hourly rate</span></div>
        <div><strong>{{ $profile->level_label }}</strong><span>Experience level</span></div>
        <div><strong>{{ $profile->skills->count() }}</strong><span>{{ Str::plural('Skill', $profile->skills->count()) }}</span></div>
        <div><strong>{{ $profile->portfolioItems->count() }}</strong><span>Portfolio {{ Str::plural('project', $profile->portfolioItems->count()) }}</span></div>
      </div>
    </div>
    <div class="fl-layout fl-layout--right">
      <div class="stack">
        <div class="card prose"><h2>Overview</h2><p class="pre-line">{{ $profile->overview }}</p></div>
        <div class="card"><h2 class="card-title">Portfolio</h2>
          @if ($profile->portfolioItems->isEmpty())
            <p class="text-muted mb-0">No portfolio projects added yet.</p>
          @else
            <div class="fl-portfolio">
              @foreach ($profile->portfolioItems as $item)
                <article class="fl-profile-item">
                  <div class="fl-port">
                    <div class="fl-port__img fl-port__img--{{ 'abcd'[$loop->index % 4] }}">
                      @if ($item->image_urls)<a href="{{ $item->image_urls[0] }}" target="_blank" rel="noopener"><img src="{{ $item->image_urls[0] }}" alt="{{ $item->title }}" loading="lazy"></a>@else<i class="bi bi-folder2-open"></i>@endif
                    </div>
                    <span>{{ $item->title }}</span>
                  </div>
                  @if (count($item->image_urls) > 1)
                    <div class="fl-thumbs mt-2">@foreach (array_slice($item->image_urls, 1) as $image)<a href="{{ $image }}" target="_blank" rel="noopener"><img src="{{ $image }}" alt="{{ $item->title }}, picture {{ $loop->iteration + 1 }}" loading="lazy"></a>@endforeach</div>
                  @endif
                  @if ($item->description)<p class="pre-line">{{ $item->description }}</p>@endif
                  @if ($item->url)<a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer nofollow">View project <i class="bi bi-arrow-up-right"></i></a>@endif
                </article>
              @endforeach
            </div>
          @endif
        </div>
        <div class="card"><h2 class="card-title">Employment history</h2>
          @forelse ($profile->experiences as $item)
            <div class="fl-item-row"><span class="icon-box"><i class="bi bi-building"></i></span><div><strong>{{ $item->title }} — {{ $item->company }}</strong><span>{{ $item->summary }}</span></div></div>
          @empty
            <p class="text-muted mb-0">No employment history added yet.</p>
          @endforelse
        </div>
        <div class="card"><h2 class="card-title">Education</h2>
          @forelse ($profile->educations as $item)
            <div class="fl-item-row"><span class="icon-box"><i class="bi bi-mortarboard"></i></span><div><strong>{{ $item->degree ?: 'Education' }}</strong><span>{{ implode(' · ', array_filter([$item->school, $item->year])) }}</span></div></div>
          @empty
            <p class="text-muted mb-0">No education details added yet.</p>
          @endforelse
        </div>
        <div class="card"><h2 class="card-title">Certifications</h2>
          @forelse ($profile->certifications as $item)
            <div class="fl-item-row"><span class="icon-box icon-box--green"><i class="bi bi-award"></i></span><div><strong>{{ $item->name }}</strong><span>{{ $item->summary }}</span></div></div>
          @empty
            <p class="text-muted mb-0">No certifications added yet.</p>
          @endforelse
        </div>
      </div>
      <aside class="fl-side">
        <div class="card"><h2 class="card-title tag-title">Skills</h2><div class="fl-skills">@foreach ($profile->skills as $skill)<span class="chip chip--sm">{{ $skill->name }}</span>@endforeach</div></div>
        <div class="card"><h2 class="card-title tag-title">Languages</h2><ul class="fl-qa">
          @forelse ($profile->languages as $language)<li><i class="bi bi-translate"></i>{{ $language->name }} ({{ $language->level }})</li>@empty<li class="text-muted">No languages added yet.</li>@endforelse
        </ul></div>
        @if ($profile->category)<div class="card"><h2 class="card-title tag-title">Category</h2><p class="mb-0"><i class="bi {{ $profile->category->icon }} text-primary"></i> {{ $profile->category->name }}</p></div>@endif
      </aside>
    </div>
  </div>
</section>
@endsection
