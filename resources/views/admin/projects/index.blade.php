@extends('layouts.admin')
@section('title', 'Projects')
@section('subtitle', 'Work posted by clients. Remove anything that breaks the rules.')
@section('content')
<div class="card card--flush">
  <form class="adm-filters" data-auto>
    @if (request('client'))<input type="hidden" name="client" value="{{ (int) request('client') }}">@endif
    <x-admin.search placeholder="Title, client or hired freelancer" :clear="route('admin.projects.index')" :keys="['q', 'status', 'category', 'client']">
    <select class="select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (\App\Models\Project::STATUSES + ['featured' => 'Featured'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
    <select class="select" name="category" aria-label="Category"><option value="">All categories</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->name }}</option>@endforeach</select>
    </x-admin.search>
  </form>
  @if ($projects->isEmpty())
    <x-empty icon="bi-megaphone" title="No projects found" text="Try another search or clear the filters." />
  @else
    <p class="adm-count">{{ number_format($projects->total()) }} {{ Str::plural('project', $projects->total()) }}</p>
    @include('admin.projects._table', ['withClient' => true])
    {{ $projects->links() }}
  @endif
</div>
@endsection
