@props(['project', 'heading' => 'h3'])
{{-- Load Project::CARD before using this in a list. --}}
@php $me = auth('web')->user(); @endphp
<article class="fl-pcard">
  <div class="fl-pcard__top">
    <span class="fl-pcard__posted">Posted {{ $project->created_at->diffForHumans() }}</span>
    @if ($project->is_featured)<span class="fl-feat"><i class="bi bi-lightning-charge-fill"></i>Featured</span>@endif
    @unless ($project->isOpen())<span class="fl-status fl-status--done">Closed</span>@endunless
    @if ($me?->isFreelancer())
      @php $saved = $me->hasSaved($project); @endphp
      <button @class(['fl-like', 'is-on' => $saved]) type="button" data-save="{{ route('projects.save', $project) }}" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ $saved ? 'Remove from saved' : 'Save' }}"><i class="bi {{ $saved ? 'bi-heart-fill' : 'bi-heart' }}"></i></button>
    @endif
  </div>
  <{{ $heading }} class="fl-pcard__title"><a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></{{ $heading }}>
  <ul class="fl-meta">
    <li class="fl-meta__budget"><i class="bi bi-cash-stack"></i><span>{{ $project->type_label }}: <strong>{{ $project->budget_label }}</strong></span></li>
    <li><i class="bi bi-bar-chart"></i><span>{{ $project->level_label }}</span></li>
    <li><i class="bi bi-calendar3"></i><span>{{ $project->duration_label }}</span></li>
    <li><i class="bi bi-globe2"></i><span>Talent: {{ $project->talent_label }}</span></li>
  </ul>
  <p class="fl-pcard__sum">{{ \App\Support\RichText::excerpt($project->description, 300) }}</p>
  <div class="fl-skills">@foreach ($project->skills as $skill)<span class="chip chip--sm">{{ $skill->name }}</span>@endforeach</div>
  <div class="fl-pcard__foot">
    <span><i class="bi bi-building"></i>{{ $project->client->display_name }}</span>
    <span><i class="bi bi-geo-alt"></i>{{ $project->client->country_name }}</span>
    @isset($project->proposals_count)<span><i class="bi bi-people"></i>Proposals: <b>{{ $project->proposals_count }}</b></span>@endisset
  </div>
</article>
