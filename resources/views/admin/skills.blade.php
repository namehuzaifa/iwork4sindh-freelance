@extends('layouts.admin')
@section('title', 'Skills')
@section('subtitle', 'People can type any skill. New ones wait here before they are suggested to everyone.')
@php $new = ['_action' => route('admin.skills.store'), '_method' => 'POST', 'name' => '', 'categories' => []]; @endphp
@section('actions')<button class="btn btn-primary btn-sm" type="button" data-modal-open="skill" data-fill="{{ json_encode($new) }}"><i class="bi bi-plus-lg"></i>Add skill</button>@endsection
@section('content')
<div class="card card--flush">
  <nav class="adm-tabs" aria-label="Skill status">
    <a href="{{ route('admin.skills.index', ['tab' => 'pending']) }}" @class(['is-active' => $tab === 'pending'])>Waiting for review <b>{{ $pending }}</b></a>
    <a href="{{ route('admin.skills.index', ['tab' => 'approved']) }}" @class(['is-active' => $tab === 'approved'])>Approved <b>{{ $approved }}</b></a>
  </nav>
  <form class="adm-filters" data-auto><input type="hidden" name="tab" value="{{ $tab }}">
    <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search skills" aria-label="Search skills">
    @if ($tab === 'approved')<select class="select" name="category" aria-label="Category"><option value="">All categories</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) request('category') === $category->id)>{{ $category->name }}</option>@endforeach</select>@endif
    <button class="btn btn-primary btn-sm" type="submit">Search</button>
  </form>
  @if ($skills->isEmpty())
    <x-empty icon="bi-stars" :title="$tab === 'pending' ? 'Nothing to review' : 'No skills found'" :text="$tab === 'pending' ? 'New skills typed by freelancers and clients will appear here.' : 'Try another search.'" />
  @else
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Skill</th><th>Categories</th><th class="num">Freelancers</th><th class="num">Projects</th><th>Added</th><th><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
        @foreach ($skills as $skill)
          @php
            $values = ['_action' => route('admin.skills.update', $skill), '_method' => 'PUT', 'name' => $skill->name, 'categories' => $skill->categories->pluck('id')];
            $mergeValues = ['_action' => route('admin.skills.merge', $skill), 'into' => '', '$text' => ['skill' => $skill->name]];
            $used = $skill->freelancers_count + $skill->projects_count;
            $warning = "Delete “{$skill->name}”?".($used ? " It will be removed from {$used} ".($used === 1 ? 'profile or project.' : 'profiles and projects.') : '');
          @endphp
          <tr>
            <td><strong>{{ $skill->name }}</strong></td>
            <td>@forelse ($skill->categories as $category)<span class="chip chip--sm">{{ $category->name }}</span>@empty<span class="adm-none">None</span>@endforelse</td>
            <td class="num">{{ $skill->freelancers_count }}</td>
            <td class="num">{{ $skill->projects_count }}</td>
            <td class="nowrap">{{ $skill->created_at?->format('j M Y') }}</td>
            <td><div class="adm-actions">
              <button class="btn btn-sm {{ $skill->is_approved ? 'btn-soft' : 'btn-primary' }}" type="button" data-modal-open="skill" data-fill="{{ json_encode($values) }}">{{ $skill->is_approved ? 'Edit' : 'Approve' }}</button>
              <button class="btn btn-outline btn-sm" type="button" data-modal-open="merge" data-fill="{{ json_encode($mergeValues) }}">Merge</button>
              <form method="post" action="{{ route('admin.skills.destroy', $skill) }}" data-confirm="{{ $warning }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="Delete {{ $skill->name }}"><i class="bi bi-trash3"></i></button></form>
            </div></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $skills->links() }}
  @endif
</div>
<x-admin.modal id="skill" title="Skill" submit="Save and approve">
  <input type="hidden" name="_method" value="POST">
  <div class="field"><label class="label" for="skillName">Name <span class="req">*</span></label><input class="input" id="skillName" name="name" maxlength="60" required></div>
  <div class="field"><span class="label">Suggest it in these categories</span><div class="adm-checks">@foreach ($categories as $category)<label class="check"><input type="checkbox" name="categories[]" value="{{ $category->id }}"> {{ $category->name }}</label>@endforeach</div></div>
</x-admin.modal>
<x-admin.modal id="merge" title="Merge skills" submit="Merge">
  <p class="text-muted mb-0">Every profile and project with “<strong data-text="skill">this skill</strong>” will get the skill you choose, and the old name will be deleted. This cannot be undone.</p>
  <div class="field"><label class="label" for="mergeInto">Merge into <span class="req">*</span></label><input class="input" id="mergeInto" name="into" list="skillNames" autocomplete="off" placeholder="Start typing an approved skill" required><datalist id="skillNames">@foreach ($names as $name)<option value="{{ $name }}"></option>@endforeach</datalist></div>
</x-admin.modal>
@endsection
