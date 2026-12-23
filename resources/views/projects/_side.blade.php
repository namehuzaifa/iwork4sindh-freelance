{{-- Right column of "Find Work": the freelancer's own card, or what to do next for everyone else. --}}
@if ($hasMatches)
  @php $profile = $me->freelancerProfile; @endphp
  <div class="card fl-mycard">
    <a class="fl-mycard__top" href="{{ $me->profile_url }}"><x-avatar :user="$me" size="xl" /><strong>{{ $me->full_name }}</strong><span>{{ $profile->title }}</span></a>
    <a class="fl-mycard__bar" href="{{ route('freelancer.profile.edit') }}"><span class="row-between"><span>Profile strength</span><b>{{ $profile->strength }}%</b></span><span class="progress"><span style="width:{{ $profile->strength }}%"></span></span></a>
    <dl class="fl-mycard__facts">
      <div><dt>Visibility</dt><dd>{{ $profile->visibility_label }} <a href="{{ route('freelancer.profile.edit') }}#sec-settings" aria-label="Change who can see your profile"><i class="bi bi-pencil"></i></a></dd></div>
      <div><dt>Availability</dt><dd>{{ $profile->availability_label }} <a href="{{ route('freelancer.profile.edit') }}#sec-intro" aria-label="Change your availability"><i class="bi bi-pencil"></i></a></dd></div>
    </dl>
    <a class="btn btn-outline btn-block btn-sm" href="{{ route('freelancer.profile.edit') }}">{{ $profile->strength < 100 ? 'Complete your profile' : 'Edit profile' }}</a>
  </div>
  <nav class="card fl-mycard__links" aria-label="Your work">
    @foreach ([
      ['bi-file-earmark-text', 'Active proposals', $counts['proposals'], route('proposals')],
      ['bi-envelope-paper', 'Invitations', $counts['invites'], route('proposals', ['tab' => 'invites'])],
      ['bi-heart', 'Saved projects', $counts['saved'], route('saved')],
      ['bi-kanban', 'Active contracts', $counts['contracts'], route('workspace')],
    ] as [$icon, $label, $count, $url])
      <a href="{{ $url }}"><i class="bi {{ $icon }}"></i>{{ $label }}<span class="count">{{ $count }}</span></a>
    @endforeach
  </nav>
@elseif ($me?->isFreelancer())
  <div class="card"><h2 class="card-title">Finish your profile</h2><p class="text-muted">Clients see your profile with every proposal. It takes about 10 minutes.</p><a class="btn btn-primary btn-block" href="{{ route('freelancer.profile.create') }}">Create your profile</a></div>
@elseif ($me)
  <div class="card"><h2 class="card-title">Looking for someone?</h2><p class="text-muted">Post your project and freelancers send you their bids. You accept the one you like.</p><a class="btn btn-primary btn-block" href="{{ route('post-project') }}"><i class="bi bi-plus-lg"></i>Post a project</a><a class="btn btn-ghost btn-block mt-2" href="{{ route('find-talent') }}">Find talent</a></div>
@else
  <div class="card"><h2 class="card-title">Work with clients worldwide</h2><p class="text-muted">Create a free profile to send bids, chat with clients and build your reviews.</p><a class="btn btn-primary btn-block" href="{{ route('signup', ['role' => 'freelancer']) }}">Sign up as a freelancer</a><a class="btn btn-ghost btn-block mt-2" href="{{ route('login') }}">Log in</a></div>
@endif
