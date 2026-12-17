@extends('layouts.admin')
@section('title', 'Categories')
@section('subtitle', 'Shown on the home page, in sign-up and in search. Lower order numbers come first.')
@php
  $new = ['_action' => route('admin.categories.store'), '_method' => 'POST', 'name' => '', 'icon' => 'bi-grid', 'sort_order' => ($categories->max('sort_order') ?? 0) + 1, 'is_active' => 1];
@endphp
@section('actions')<button class="btn btn-primary btn-sm" type="button" data-modal-open="category" data-fill="{{ json_encode($new) }}"><i class="bi bi-plus-lg"></i>Add category</button>@endsection
@section('content')
<div class="card card--flush"><div class="table-wrap"><table class="table">
  <thead><tr><th class="num">Order</th><th>Category</th><th class="num">Skills</th><th class="num">Freelancers</th><th class="num">Projects</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
  <tbody>
    @foreach ($categories as $category)
      @php $values = ['_action' => route('admin.categories.update', $category), '_method' => 'PUT', 'name' => $category->name, 'icon' => $category->icon, 'sort_order' => $category->sort_order, 'is_active' => (int) $category->is_active]; @endphp
      <tr>
        <td class="num">{{ $category->sort_order }}</td>
        <td><div class="t-title"><span class="icon-box"><i class="bi {{ $category->icon }}"></i></span><div><strong>{{ $category->name }}</strong><span>{{ $category->slug }}</span></div></div></td>
        <td class="num"><a href="{{ route('admin.skills.index', ['tab' => 'approved', 'category' => $category->id]) }}">{{ $category->skills_count }}</a></td>
        <td class="num">{{ $category->freelancers_count }}</td>
        <td class="num"><a href="{{ route('admin.projects.index', ['category' => $category->id]) }}">{{ $category->projects_count }}</a></td>
        <td><span class="fl-status fl-status--{{ $category->is_active ? 'open' : 'draft' }}">{{ $category->is_active ? 'Visible' : 'Hidden' }}</span></td>
        <td><div class="adm-actions">
          <button class="btn btn-soft btn-sm" type="button" data-modal-open="category" data-fill="{{ json_encode($values) }}">Edit</button>
          @unless ($category->freelancers_count + $category->projects_count)<form method="post" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete “{{ $category->name }}”?">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="Delete {{ $category->name }}"><i class="bi bi-trash3"></i></button></form>@endunless
        </div></td>
      </tr>
    @endforeach
  </tbody>
</table></div></div>
<x-admin.modal id="category" title="Category">
  <input type="hidden" name="_method" value="POST">
  <div class="field"><label class="label" for="catName">Name <span class="req">*</span></label><input class="input" id="catName" name="name" maxlength="80" required></div>
  <div class="form-grid">
    <div class="field"><label class="label" for="catIcon">Icon <span class="req">*</span></label><input class="input" id="catIcon" name="icon" maxlength="40" required><span class="help">A name from <a href="https://icons.getbootstrap.com" target="_blank" rel="noopener">Bootstrap Icons</a>, e.g. bi-palette</span></div>
    <div class="field"><label class="label" for="catOrder">Order</label><input class="input" id="catOrder" name="sort_order" type="number" min="0" max="999" required></div>
  </div>
  <div class="field"><label class="label" for="catActive">Status</label><select class="select" id="catActive" name="is_active"><option value="1">Visible</option><option value="0">Hidden</option></select></div>
</x-admin.modal>
@endsection
