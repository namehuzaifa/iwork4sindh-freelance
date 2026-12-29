@extends('layouts.app')
@php
  $editing = $project->exists;
  $steps = ['Title & category', 'Skills', 'Scope', 'Budget', 'Description', 'Review & post'];
  $limits = config('marketplace.limits');
  $hidden = $editing ? '' : 'hidden'; // a new project is filled in step by step, an existing one is shown in full
  $choices = [
      'size' => ['Project size', 'project_sizes', '', [
          'small' => ['bi-box', 'e.g. a logo or a short article'], 'medium' => ['bi-boxes', 'e.g. a website or campaign'], 'large' => ['bi-buildings', 'e.g. a full app or platform'],
      ]],
      'duration' => ['How long will it take?', 'durations', 'fl-choice--2', [
          'under_1_month' => ['bi-hourglass', ''], '1_to_3_months' => ['bi-calendar3', ''], '3_to_6_months' => ['bi-calendar-range', ''], 'over_6_months' => ['bi-calendar-check', ''],
          'custom' => ['bi-pencil-square', 'Set the number of days yourself', 'Other'],
      ]],
      'commitment' => ['How much time per week?', 'commitments', 'fl-choice--2', [
          'part_time' => ['bi-clock', 'Part-time or occasional work'], 'full_time' => ['bi-clock-fill', 'Close to full-time work'],
      ]],
      'experience_level' => ['Experience level', 'levels', '', [
          'entry' => ['bi-mortarboard', 'New to the field'], 'intermediate' => ['bi-person-check', 'Some experience'], 'expert' => ['bi-trophy', 'Deep expertise'],
      ]],
      'talent_scope' => ['Who can apply?', 'talent_scopes', 'fl-choice--2', [
          'worldwide' => ['bi-globe2', 'Freelancers from any country'], 'pakistan' => ['bi-geo-alt', 'Only freelancers based in Pakistan see it and can send a bid'],
      ]],
  ];
  $page = [
      'editing' => $editing,
      'steps' => $steps,
      'skills' => $project->skills->pluck('name'),
      'suggestions' => $categories->mapWithKeys(fn ($category) => [$category->slug => $category->skills->pluck('name')]),
      'maxSkills' => $limits['project_skills'],
      'pkr' => array_map(fn ($currency) => $currency['pkr'], config('marketplace.currencies')),
  ];
  $amount = fn (?float $value) => $value === null ? '' : rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
@endphp
@section('title', $editing ? 'Edit project' : 'Post a project')
@section('content')
<section class="fl-wrap">
  <div @class(['container', 'narrow' => $editing])>
    <nav class="breadcrumb fl-bc" aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a><i class="bi bi-chevron-right"></i>@if ($editing)<a href="{{ route('projects.show', $project) }}">{{ Str::limit($project->title, 40) }}</a><i class="bi bi-chevron-right"></i>@endif<span aria-current="page">{{ $editing ? 'Edit project' : 'Post a project' }}</span></nav>
    @if ($editing)<div class="fl-page-head"><div><h1>Edit project</h1><p>Changes are visible to freelancers as soon as you save.</p></div></div>@endif
    <div @class(['fl-wizard' => ! $editing])>
      @unless ($editing)
        <ol class="card fl-steps" id="steps">@foreach ($steps as $label)<li><span class="fl-steps__n">{{ $loop->iteration }}</span>{{ $label }}</li>@endforeach</ol>
      @endunless
      <form @class(['card form-section', 'fl-all-steps' => $editing]) id="projectForm" action="{{ $editing ? route('projects.update', $project) : route('projects.store') }}" data-method="{{ $editing ? 'PUT' : 'POST' }}" novalidate onsubmit="return false">
        @unless ($editing)<div class="fl-progress-top"><div class="row-between"><span id="stepLabel"></span></div><div class="progress"><span id="stepBar"></span></div></div>@endunless

        <div class="fl-step-panel" data-step="1"><h2>{{ $editing ? 'Title and category' : 'Start with a strong title' }}</h2><p>A clear title helps the right freelancers find your project.</p>
          <div class="form-stack">
            <div class="field"><label class="label" for="pTitle">Project title <span class="req">*</span></label><input class="input" id="pTitle" name="title" value="{{ $project->title }}" maxlength="120" placeholder="e.g. Product photography for our handicrafts store"></div>
            <div class="field"><label class="label" for="pCategory">Category <span class="req">*</span></label><select class="select" id="pCategory" name="category"><option value="">Select a category</option>@foreach ($categories as $category)<option value="{{ $category->slug }}" @selected($category->id === $project->category_id)>{{ $category->name }}</option>@endforeach</select></div>
          </div>
        </div>

        <div class="fl-step-panel" data-step="2" {{ $hidden }}><h2>What skills are needed?</h2><p>Add up to {{ $limits['project_skills'] }} skills. Freelancers with these skills see your project first.</p><div id="pSkills"></div></div>

        <div class="fl-step-panel" data-step="3" {{ $hidden }}><h2>Scope of the work</h2><p>Help freelancers understand the size and timeline.</p>
          <div class="form-stack">
            @foreach ($choices as $name => [$label, $list, $class, $options])
              <div class="field" role="radiogroup" aria-labelledby="lbl-{{ $name }}"><span class="label" id="lbl-{{ $name }}">{{ $label }}</span><div class="fl-choice {{ $class }}">
                @foreach ($options as $value => $option)
                  @php
                    [$icon, $hint] = $option;
                    $own = $option[2] ?? null; // a label of its own, for "Other"
                    // "Other" days: the project keeps its range in "duration" too, so only "custom" is ticked then
                    $on = $name === 'duration' ? ($project->duration_days ? $value === 'custom' : $project->duration === $value) : $project->$name === $value;
                  @endphp
                  <label @class(['fl-choice__wide' => $value === 'custom'])><input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($on)><span class="fl-choice__box"><i class="bi {{ $icon }}"></i><strong>{{ $own ?? config("marketplace.{$list}.{$value}") }}</strong>@if ($hint)<span>{{ $hint }}</span>@endif</span></label>
                @endforeach
              </div>
              @if ($name === 'duration')
                <div class="field mt-3" id="pDaysBox" @unless ($project->duration_days) hidden @endunless><label class="label" for="pDays">Number of days <span class="req">*</span></label>
                  <div class="input-group" style="max-width:260px"><input class="input" id="pDays" name="duration_days" type="number" min="1" max="{{ \App\Http\Requests\ProjectRequest::MAX_DAYS }}" step="1" inputmode="numeric" value="{{ $project->duration_days }}" placeholder="e.g. 15"><span class="addon">days</span></div>
                  <span class="help">From 1 to {{ \App\Http\Requests\ProjectRequest::MAX_DAYS }} days.</span></div>
              @endif
              </div>
            @endforeach
          </div>
        </div>

        <div class="fl-step-panel" data-step="4" {{ $hidden }}><h2>{{ $editing ? 'Budget' : 'Tell us about your budget' }}</h2><p>Choose the currency and how you want to pay. Freelancers see the budget in the currency you select.</p>
          <div class="form-stack">
            <div class="field" role="radiogroup" aria-labelledby="lbl-type"><span class="label" id="lbl-type">Project type</span><div class="fl-choice fl-choice--2">
              @foreach (['fixed' => ['bi-tag', 'Fixed price', 'A set amount for the whole project'], 'hourly' => ['bi-clock', 'Hourly rate', 'Pay by the hour for ongoing work']] as $value => [$icon, $label, $hint])
                <label><input type="radio" name="budget_type" value="{{ $value }}" @checked($project->budget_type === $value)><span class="fl-choice__box"><i class="bi {{ $icon }}"></i><strong>{{ $label }}</strong><span>{{ $hint }}</span></span></label>
              @endforeach
            </div></div>
            <div class="field" style="max-width:220px"><label class="label" for="pCurrency">Currency</label><select class="select" id="pCurrency" name="currency">@foreach (config('marketplace.currencies') as $code => $currency)<option value="{{ $code }}" @selected($project->currency === $code)>{{ $code }} — {{ $currency['label'] }}</option>@endforeach</select></div>
            <div class="form-grid">
              <div class="field"><label class="label" for="pMin"><span data-min-label>Project budget</span> <span class="req">*</span></label><div class="input-group"><span class="addon" data-currency></span><input class="input" id="pMin" name="budget_min" type="number" min="1" step="any" inputmode="decimal" value="{{ $amount($project->budget_min) }}" placeholder="35000"></div><span class="help" id="pHint"></span></div>
              <div class="field" id="pMaxBox"><label class="label" for="pMax">To (per hour) <span class="req">*</span></label><div class="input-group"><span class="addon" data-currency></span><input class="input" id="pMax" name="budget_max" type="number" min="1" step="any" inputmode="decimal" value="{{ $amount($project->budget_max) }}"></div></div>
            </div>
            <div class="note"><i class="bi bi-info-circle"></i><div>{{ site('name') }} doesn’t process payments. The amount and currency are the ones in the bid you accept.</div></div>
          </div>
        </div>

        <div class="fl-step-panel" data-step="5" {{ $hidden }}><h2>Describe your project</h2><p>What you need, what you already have, and what success looks like.</p>
          <div class="form-stack">
            <div class="field"><label class="label" for="pDescription">Description <span class="req">*</span></label><textarea class="textarea" id="pDescription" name="description" rows="8" maxlength="5000" placeholder="We need… Deliverables are…" data-editor>{{ $project->description }}</textarea><span class="help">At least 50 characters. Use headings and lists to make it easy to read.</span></div>
            <div class="field"><span class="label">Attachments <span class="help">(optional)</span></span>
              <x-file-box id="p" :files="$project->attachments" note="Signed-in users can download them." />
            </div>
            <div class="field"><label class="label" for="pQuestion">Screening question <span class="help">(optional)</span></label><input class="input" id="pQuestion" name="screening_question" value="{{ $project->screening_question }}" maxlength="300" placeholder="e.g. Share a link to a similar project"></div>
          </div>
        </div>

        @unless ($editing)
          <div class="fl-step-panel" data-step="6" hidden><h2>Review and post</h2><p>You can edit the project any time after posting.</p>
            <div class="card fl-review-box"><dl id="pReview"></dl></div>
            <div class="fl-note mt-6"><i class="bi bi-check2-circle"></i><div>Posting is <strong>free</strong>. Your project goes live as soon as you post it.</div></div>
          </div>
        @endunless

        <p class="help text-danger mt-4 mb-0" id="projectError" role="alert"></p>
        <div class="fl-wizard__nav">
          @if ($editing)<a class="btn btn-ghost" href="{{ route('projects.show', $project) }}">Cancel</a><button class="btn btn-primary" type="submit" id="next">Save changes</button>
          @else<button class="btn btn-ghost" type="button" id="back"><i class="bi bi-arrow-left"></i>Back</button><button class="btn btn-primary" type="submit" id="next"></button>@endif
        </div>
      </form>
    </div>
  </div>
</section>
@endsection
@push('scripts')
<script nonce="{{ csp_nonce() }}">window.PROJECT = @json($page);</script>
<script src="{{ asset_v('js/project.js') }}"></script>
@endpush
