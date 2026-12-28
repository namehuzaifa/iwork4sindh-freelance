@props(['bid'])
@php
  [$class, $label] = match (true) {
      $bid->status === \App\Models\Proposal::HIRED => ['open', 'Hired'],
      $bid->status === \App\Models\Proposal::WITHDRAWN => ['draft', 'Withdrawn'],
      ! in_array($bid->project->status, [\App\Models\Project::OPEN]) => ['done', $bid->project->isHired() ? 'Not chosen' : 'Project '.Str::lower(\App\Models\Project::STATUSES[$bid->project->status])],
      default => ['progress', 'Waiting'],
  };
@endphp
<span class="fl-status fl-status--{{ $class }}">{{ $label }}</span>
