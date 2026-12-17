@extends('layouts.admin')
@section('title', 'Projects')
@section('subtitle', 'Work posted by clients. Remove anything that breaks the rules.')
@section('content')
<div class="card card--flush">
  <form class="adm-filters" data-auto>
    @if (request('client'))<input type="hidden" name="client" value="{{ (int) request('client') }}">@endif
    <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Title, description or client" aria-label="Search">
    <select class="select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (\App\Models\Project::STATUSES + ['featured' => 'Featured'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
    <select class="select" name="category" aria-label="Category"><option value="">All categories</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->name }}</option>@endforeach</select>
    <button class="btn btn-primary btn-sm" type="submit">Search</button>
    @if (request()->hasAny(['q', 'status', 'category', 'client']))<a class="btn btn-ghost btn-sm" href="{{ route('admin.projects.index') }}">Clear</a>@endif
  </form>
  @if ($projects->isEmpty())
    <x-empty icon="bi-megaphone" title="No projects found" text="Try another search or clear the filters." />
  @else
    <p class="adm-count">{{ number_format($projects->total()) }} {{ Str::plural('project', $projects->total()) }}</p>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Project</th><th>Category</th><th>Budget</th><th>Status</th><th>Posted</th><th><span class="sr-only">Open</span></th></tr></thead>
      <tbody>
        @foreach ($projects as $project)
          <tr>
            <td style="min-width:260px"><div class="t-title"><div><strong><a href="{{ route('admin.projects.show', $project) }}">{{ $project->title }}</a></strong><span>{{ $project->client->display_name }}</span></div></div></td>
            <td>{{ $project->category->name }}</td>
            <td class="nowrap">{{ $project->budget_label }}</td>
            <td class="nowrap"><x-admin.project-status :project="$project" /></td>
            <td class="nowrap">{{ $project->created_at->format('j M Y') }}</td>
            <td><div class="adm-actions"><a class="btn btn-soft btn-sm" href="{{ route('admin.projects.show', $project) }}">Open</a></div></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $projects->links() }}
  @endif
</div>
@endsection
