@extends('layouts.admin')
@section('title', 'Admins')
@section('subtitle', 'Moderators manage users, skills, categories and messages. Super admins also manage admins, download user data and see the activity log.')
@section('actions')<button class="btn btn-primary btn-sm" type="button" data-modal-open="addAdmin"><i class="bi bi-plus-lg"></i>Add admin</button>@endsection
@section('content')
@if ($new = session('new_password'))
  <div class="adm-secret" role="status"><strong>New password for {{ $new['email'] }}</strong><br><code>{{ $new['password'] }}</code><p class="help mb-0 mt-2">Copy it now and share it safely. It is shown only once.</p></div>
@endif
<div class="card card--flush"><div class="table-wrap"><table class="table">
  <thead><tr><th>Admin</th><th>Role</th><th>Status</th><th>Last login</th><th><span class="sr-only">Actions</span></th></tr></thead>
  <tbody>
    @foreach ($admins as $admin)
      @php $values = ['_action' => route('admin.admins.update', $admin), 'name' => $admin->name, 'role' => $admin->role, 'checks_identity' => (int) $admin->checks_identity, 'is_active' => (int) $admin->is_active]; @endphp
      <tr>
        <td><div class="t-title"><span class="initials adm-ini">{{ \App\Models\User::initialsOf($admin->name) }}</span><div><strong>{{ $admin->name }}</strong><span>{{ $admin->email }}</span></div></div></td>
        <td>{{ $admin->role_label }}@if (! $admin->isSuper() && $admin->checks_identity)<div class="help">Checks identities</div>@endif</td>
        <td><span class="fl-status fl-status--{{ $admin->is_active ? 'open' : 'draft' }}">{{ $admin->is_active ? 'Active' : 'Not active' }}</span></td>
        <td class="nowrap">{{ $admin->last_login_at?->format('j M Y, g:i a') ?? 'Never' }}</td>
        <td><div class="adm-actions">
          @if ($admin->is(auth('admin')->user()))<a class="btn btn-ghost btn-sm" href="{{ route('admin.account') }}">My account</a>@else
            <button class="btn btn-soft btn-sm" type="button" data-modal-open="editAdmin" data-fill="{{ json_encode($values) }}">Edit</button>
            <form method="post" action="{{ route('admin.admins.reset-password', $admin) }}" data-confirm="Create a new password for {{ $admin->name }}? The old one stops working immediately.">@csrf<button class="btn btn-outline btn-sm" type="submit">New password</button></form>
          @endif
        </div></td>
      </tr>
    @endforeach
  </tbody>
</table></div></div>
<x-admin.modal id="addAdmin" title="Add admin" :action="route('admin.admins.store')" submit="Add admin">
  <div class="field"><label class="label" for="aName">Name <span class="req">*</span></label><input class="input" id="aName" name="name" maxlength="120" required></div>
  <div class="field"><label class="label" for="aEmail">Email <span class="req">*</span></label><input class="input" id="aEmail" name="email" type="email" maxlength="255" required></div>
  <div class="field"><label class="label" for="aRole">Role</label><select class="select" id="aRole" name="role"><option value="moderator">Moderator</option><option value="super_admin">Super admin</option></select></div>
  <div class="field"><label class="label" for="aIdentity">Identity documents</label><select class="select" id="aIdentity" name="checks_identity"><option value="0">Cannot open them</option><option value="1">May open and check them</option></select><span class="help">CNICs, passports and selfies. Super admins always can.</span></div>
  <p class="help mb-0">A password is created for you and shown once.</p>
</x-admin.modal>
<x-admin.modal id="editAdmin" title="Edit admin" method="PUT">
  <div class="field"><label class="label" for="eName">Name <span class="req">*</span></label><input class="input" id="eName" name="name" maxlength="120" required></div>
  <div class="form-grid">
    <div class="field"><label class="label" for="eRole">Role</label><select class="select" id="eRole" name="role"><option value="moderator">Moderator</option><option value="super_admin">Super admin</option></select></div>
    <div class="field"><label class="label" for="eActive">Status</label><select class="select" id="eActive" name="is_active"><option value="1">Active</option><option value="0">Not active (cannot log in)</option></select></div>
    <div class="field span-2"><label class="label" for="eIdentity">Identity documents</label><select class="select" id="eIdentity" name="checks_identity"><option value="0">Cannot open them</option><option value="1">May open and check them</option></select><span class="help">CNICs, passports and selfies. Super admins always can.</span></div>
  </div>
</x-admin.modal>
@endsection
