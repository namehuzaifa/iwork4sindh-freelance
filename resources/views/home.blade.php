@extends('layouts.app')
@section('title', 'Hire talent, find work')
@push('styles')<link rel="stylesheet" href="{{ asset_v('css/home.css') }}">@endpush
@section('content')
    <!-- ====================== 1. Hero ====================== -->
    <section class="hx-hero hx-tex hx-tex--fade" style="--tex-opacity:.05">
      <div class="container">
        <div>
          <div class="hx-pill"><b>NEW</b>Freelancing by iWork4Sindh</div>
          <h1>Hire great talent.<br><em>Find work worldwide.</em></h1>
          <p class="hx-lead">A marketplace built for Sindh and open to the world — post a project, compare proposals and work together in one place.</p>

          <div class="hx-search" data-tabset>
            <div class="hx-search__tabs" role="tablist">
              <button type="button" class="is-active" role="tab" aria-selected="true" data-tab="talent">I want to hire</button>
              <button type="button" role="tab" aria-selected="false" data-tab="work">I want to work</button>
            </div>
            <form data-panel="talent" action="{{ route('find-talent') }}" role="search">
              <label class="hx-search__field">
                <span class="sr-only">Search freelancers</span>
                <i class="bi bi-search"></i>
                <input type="text" name="q" placeholder="Search skills, e.g. Laravel, Arabic translation…">
              </label>
              <button class="btn btn-primary btn-lg" type="submit">Find Talent</button>
            </form>
            <form data-panel="work" action="{{ route('find-work') }}" role="search" hidden>
              <label class="hx-search__field">
                <span class="sr-only">Search projects</span>
                <i class="bi bi-search"></i>
                <input type="text" name="q" placeholder="Search projects, e.g. logo design, Power BI…">
              </label>
              <button class="btn btn-primary btn-lg" type="submit">Find Work</button>
            </form>
            <div class="hx-chips"><span>Popular:</span>
              @foreach ($popular as $category)
                <a class="hx-chip" href="{{ route('find-work', ['cat' => $category->slug]) }}">{{ trim(preg_split('/[,&]/', $category->name)[0]) }}</a>
              @endforeach
            </div>
          </div>

          <div class="hx-trust">
            <span><i class="bi bi-patch-check-fill"></i>Free to join</span>
            <span><i class="bi bi-globe2"></i>Worldwide opportunities</span>
            <span><i class="bi bi-currency-exchange"></i>PKR · USD · EUR</span>
          </div>
        </div>

        <div class="hx-stage" aria-hidden="true">
          <div class="hx-stage__frame">
            <img src="{{ asset_v('images/home/hero.jpg') }}" alt="" width="1000" height="1200" fetchpriority="high">
          </div>
          <div class="hx-float hx-float--b">
            <span class="icon-box"><i class="bi bi-flag"></i></span>
            <div><strong>Milestone approved</strong><small>Design mockups · 2 of 4</small></div>
          </div>
          <div class="hx-float hx-float--c">
            <b>PKR · USD · EUR</b>
            <small>Set your rate in any of them</small>
          </div>
        </div>
      </div>
    </section>

    <!-- ====================== 2. Stats ====================== -->
    <div class="hx-stats-wrap">
      <div class="container">
        <div class="hx-stats hx-stagger">
          @foreach ([
            [$categories->count(), 'Skill categories'],
            [$categories->sum(fn ($category) => $category->skills->count()), 'Skills to choose from'],
            [$countryCount, 'Countries you can work from'],
            [count(config('marketplace.currencies')), 'Currencies: PKR · USD · EUR'],
          ] as [$number, $label])
            <div class="hx-stat reveal" style="--i:{{ $loop->index }}"><b>{{ $number }}</b><span>{{ $label }}</span></div>
          @endforeach
        </div>
      </div>
    </div>

    <!-- ====================== 3. Government backing ========= -->
    <section class="hx-gov">
      <div class="container">
        <div class="hx-gov__lead">
          <i class="bi bi-bank2"></i>
          <div>
            <strong>Powered by the Information Department</strong>
            <span>Government of Sindh</span>
          </div>
        </div>
        <div class="hx-gov__marks">
          <a href="https://play.google.com/store/apps/details?id=com.sindh.iworkforsindh" target="_blank" rel="noopener"><img src="{{ asset_v('images/google-play.png') }}" alt="Get the iWork4Sindh app on Google Play" height="34"></a>
          <a href="https://apps.apple.com/pk/app/iwork4sindh/id6745734134" target="_blank" rel="noopener"><img src="{{ asset_v('images/app-store.png') }}" alt="Download the iWork4Sindh app on the App Store" height="34"></a>
        </div>
      </div>
    </section>

    <div class="hx-rule" aria-hidden="true"><span></span></div>

    <!-- ====================== 4. Categories ================= -->
    <section class="hx-page">
      <div class="container">
        <div class="section-head">
          <div>
            <div class="eyebrow">Browse by category</div>
            <h2>Talent for every kind of work</h2>
          </div>
          <a class="btn btn-outline btn-sm" href="{{ route('find-work') }}">All projects <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="hx-cats hx-stagger">
          @php $busiest = max(1, $categories->max('projects_count')); @endphp
          @foreach ($categories as $category)
            <a class="hx-cat reveal" style="--i:{{ $loop->index }}" href="{{ route('find-work', ['cat' => $category->slug]) }}">
              <span class="hx-cat__seal" aria-hidden="true"></span>
              <span class="hx-cat__ico"><i class="bi {{ $category->icon }}"></i></span>
              <span class="hx-cat__name">{{ $category->name }}</span>
              <span class="hx-cat__skills">
                @foreach ($category->skills->take(2) as $skill)<em>{{ $skill->name }}</em>@endforeach
                @if ($category->skills->count() > 2)<em class="is-more">+{{ $category->skills->count() - 2 }}</em>@endif
              </span>
              <span class="hx-cat__foot"><span><b>{{ number_format($category->projects_count) }}</b> {{ Str::plural('project', $category->projects_count) }}</span><i class="bi bi-arrow-right" aria-hidden="true"></i></span>
              <span class="hx-cat__bar" aria-hidden="true"><i style="--w:{{ round(100 * $category->projects_count / $busiest) }}%"></i></span>
            </a>
          @endforeach
        </div>
      </div>
    </section>

    <!-- ====================== 5. Two paths ================== -->
    <section class="hx-page hx-page--tint">
      <div class="container">
        <div class="section-head section-head--center">
          <div class="eyebrow">Two ways in</div>
          <h2>Whichever side you're on, start here</h2>
          <p>Clients and freelancers get separate accounts, each with its own dashboard.</p>
        </div>
        <div class="hx-paths hx-stagger">
          <article class="hx-path reveal" style="--i:0">
            <div class="hx-path__media">
              <img src="{{ asset_v('images/home/path-client.jpg') }}" alt="Two people reviewing a project together on a laptop" width="900" height="640" loading="lazy">
              <span class="hx-path__tag"><i class="bi bi-building"></i>For clients</span>
            </div>
            <div class="hx-path__body">
              <h3>Bring your next project to life</h3>
              <p>Meet skilled freelancers, compare proposals side by side and keep everything moving in one workspace.</p>
              <ul>
                <li><i class="bi bi-check2-circle"></i>Post a project and review proposals</li>
                <li><i class="bi bi-check2-circle"></i>Compare bids and accept the best one</li>
                <li><i class="bi bi-check2-circle"></i>Manage milestones and project chat</li>
              </ul>
              <a class="btn btn-primary" href="{{ route('signup', ['role' => 'client']) }}">Start hiring <i class="bi bi-arrow-right"></i></a>
            </div>
          </article>
          <article class="hx-path reveal" style="--i:1">
            <div class="hx-path__media">
              <img src="{{ asset_v('images/home/path-free.jpg') }}" alt="A freelancer working at a desk on a laptop" width="900" height="640" loading="lazy">
              <span class="hx-path__tag"><i class="bi bi-person-workspace"></i>For freelancers</span>
            </div>
            <div class="hx-path__body">
              <h3>Turn your skills into opportunity</h3>
              <p>Build a profile that stands out, find work that fits your skills and grow lasting client relationships.</p>
              <ul>
                <li><i class="bi bi-check2-circle"></i>Showcase your skills and portfolio</li>
                <li><i class="bi bi-check2-circle"></i>Send proposals at your own rate</li>
                <li><i class="bi bi-check2-circle"></i>Set your rate in PKR, USD or EUR</li>
              </ul>
              <a class="btn btn-primary" href="{{ route('signup', ['role' => 'freelancer']) }}">Build your profile <i class="bi bi-arrow-right"></i></a>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- ====================== 6. How it works =============== -->
    <section class="hx-page">
      <div class="container">
        <div class="section-head section-head--center">
          <div class="eyebrow">How it works</div>
          <h2>From first proposal to final review</h2>
          <p>Four steps, whichever side of the project you're on.</p>
        </div>

        <div data-tabset>
          <div class="hx-how__tabs" role="tablist">
            <button type="button" class="is-active" role="tab" aria-selected="true" data-tab="client"><i class="bi bi-building"></i>For clients</button>
            <button type="button" role="tab" aria-selected="false" data-tab="free"><i class="bi bi-person-workspace"></i>For freelancers</button>
          </div>

          <div data-panel="client">
            <div class="hx-steps hx-stagger">
              <div class="hx-step reveal" style="--i:0"><span class="hx-step__n">1</span><strong>Create your account</strong><p>Sign up as a client and tell freelancers about your business.</p></div>
              <div class="hx-step reveal" style="--i:1"><span class="hx-step__n">2</span><strong>Post a project</strong><p>Describe the work, the skills you need, your budget and timeline.</p></div>
              <div class="hx-step reveal" style="--i:2"><span class="hx-step__n">3</span><strong>Accept a bid</strong><p>Compare proposals and accept the bid you like. The contract starts on its terms.</p></div>
              <div class="hx-step reveal" style="--i:3"><span class="hx-step__n">4</span><strong>Approve milestones</strong><p>Track the work in the workspace and leave a review at the end.</p></div>
            </div>
            <div class="text-center mt-8"><a class="btn btn-outline" href="{{ route('guide') }}#client">See the client journey <i class="bi bi-arrow-right"></i></a></div>
          </div>

          <div data-panel="free" hidden>
            <div class="hx-steps hx-stagger">
              <div class="hx-step reveal" style="--i:0"><span class="hx-step__n">1</span><strong>Build your profile</strong><p>Add your skills, portfolio, rate, languages and location.</p></div>
              <div class="hx-step reveal" style="--i:1"><span class="hx-step__n">2</span><strong>Strengthen your profile</strong><p>Add certificates and work samples so clients can trust your skills.</p></div>
              <div class="hx-step reveal" style="--i:2"><span class="hx-step__n">3</span><strong>Send proposals</strong><p>Find projects that match you and propose your rate or a fixed price.</p></div>
              <div class="hx-step reveal" style="--i:3"><span class="hx-step__n">4</span><strong>Deliver &amp; get reviewed</strong><p>Submit milestones, get approvals and build your reputation.</p></div>
            </div>
            <div class="text-center mt-8"><a class="btn btn-outline" href="{{ route('guide') }}#freelancer">See the freelancer journey <i class="bi bi-arrow-right"></i></a></div>
          </div>
        </div>
      </div>
    </section>

    <div class="hx-rule hx-rule--dark" aria-hidden="true"><span></span></div>

    <!-- ====================== 7. Dark band ================== -->
    <section class="hx-band">
      <div class="container">
        <div>
          <div class="eyebrow">Built for Sindh</div>
          <h2>Local talent, global clients — without leaving home.</h2>
          <p>Work from Karachi, Hyderabad, Sukkur or a village with a good connection. Set your rate in rupees, invoice a client in dollars, and keep the whole project in one workspace.</p>
          <a class="btn btn-light btn-lg" href="{{ route('find-work') }}">Browse open projects <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="hx-band__figs hx-stagger">
          @foreach ([
            [number_format($categories->count()), 'Categories, from development to tutoring'],
            ['Free', 'No joining fee and no commission'],
            ['Worldwide', 'Clients and freelancers from any country'],
            ['PKR · USD · EUR', 'Set your rate in the currency you want'],
          ] as [$figure, $label])
            <div class="hx-band__fig reveal" style="--i:{{ $loop->index }}"><b>{{ $figure }}</b><span>{{ $label }}</span></div>
          @endforeach
        </div>
      </div>
    </section>

    <div class="hx-rule hx-rule--dark" aria-hidden="true"><span></span></div>

    @if ($topTalent->isNotEmpty())
    <!-- ====================== 8. Top talent ================= -->
    <section class="hx-page">
      <div class="container">
        <div class="section-head">
          <div>
            <div class="eyebrow">Talent</div>
            <h2>{{ $topRated ? 'Top rated freelancers' : 'Meet our freelancers' }}</h2>
            @if ($topRated)<p>Rated by clients who hired them here.</p>@endif
          </div>
          <a class="btn btn-outline btn-sm" href="{{ route('find-talent', $topRated ? ['sort' => 'rating'] : []) }}">Browse talent <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="grid grid-3">
          @foreach ($topTalent as $profile)<x-freelancer-card :profile="$profile" />@endforeach
        </div>
      </div>
    </section>
    @endif

    @if ($services->count() >= 3)
    <!-- ====================== 9. Services =================== -->
    <section class="hx-page">
      <div class="container">
        <div class="section-head">
          <div>
            <div class="eyebrow">Services</div>
            <h2>Ready to order, at a fixed price</h2>
          </div>
          <a class="btn btn-outline btn-sm" href="{{ route('services') }}">Browse services <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="grid grid-4">@foreach ($services as $service)<x-service-card :service="$service" />@endforeach</div>
      </div>
    </section>
    @endif

    @if ($latestProjects->isNotEmpty())
    <!-- ====================== 10. Latest projects =========== -->
    <section class="hx-page">
      <div class="container">
        <div class="section-head">
          <div>
            <div class="eyebrow">Latest projects</div>
            <h2>Fresh projects from around the world</h2>
          </div>
          <a class="btn btn-outline btn-sm" href="{{ route('find-work') }}">Browse all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="grid grid-2">@foreach ($latestProjects as $project)<x-project-card :project="$project" />@endforeach</div>
      </div>
    </section>
    @endif

    <!-- ====================== 11. FAQ ======================= -->
    <section class="hx-page hx-page--tint">
      <div class="container">
        <div class="section-head section-head--center">
          <div class="eyebrow">Before you start</div>
          <h2>Questions people ask first</h2>
        </div>
        <div class="hx-faq">
          <details open>
            <summary>Does it cost anything to join?</summary>
            <p>No. Creating an account, building a profile and browsing projects are all free. You only agree a price with the other side of a project. iWork4Sindh does not take a commission or process payments.</p>
          </details>
          <details>
            <summary>Can I be both a client and a freelancer?</summary>
            <p>Yes, but they are separate accounts with separate dashboards. Sign up for the second one with a different email address whenever you need it.</p>
          </details>
          <details>
            <summary>How do I get paid, and in which currency?</summary>
            <p>You set your rate in the currency you prefer — Pakistani rupees, US dollars or euros — and clients see it in that currency. Agreeing and sending the money itself stays between you and your client.</p>
          </details>
          <details>
            <summary>Do I need to be in Sindh to use it?</summary>
            <p>No. The platform is built for Sindh and backed by the Government of Sindh, but clients and freelancers can be anywhere in the world.</p>
          </details>
        </div>
      </div>
    </section>

    <!-- ====================== 12. Closing CTA =============== -->
    <section class="hx-cta">
      <div class="container">
        <h2>Ready to start your next project?</h2>
        <p>Create a free account as a client or a freelancer. It takes a couple of minutes, and you can create the other kind of account later.</p>
        <div class="hx-cta__btns">
          <a class="btn btn-light btn-lg" href="{{ route('signup', ['role' => 'client']) }}">Hire a freelancer</a>
          <a class="btn btn-outline btn-lg" href="{{ route('signup', ['role' => 'freelancer']) }}">Find work</a>
        </div>
      </div>
    </section>
  
@endsection
