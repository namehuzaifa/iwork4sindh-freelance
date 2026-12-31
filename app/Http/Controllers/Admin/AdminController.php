<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Super admins only. Nobody can change their own role or status, so one super admin always remains. */
class AdminController extends Controller
{
    public function index(): View
    {
        return view('admin.admins', ['admins' => Admin::orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:admins'],
            'role' => ['required', Rule::in(array_keys(Admin::ROLES))],
            'checks_identity' => ['sometimes', 'boolean'],
        ]);

        $password = Str::password(16, symbols: false);
        $admin = Admin::create($data + ['password' => $password]);
        AdminActivity::record('admin.created', "Added admin {$admin->email} ({$admin->role_label})", $admin);

        return back()->with('new_password', ['email' => $admin->email, 'password' => $password]);
    }

    public function update(Request $request, Admin $admin): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::in(array_keys(Admin::ROLES))],
            'checks_identity' => ['sometimes', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ]);
        if ($admin->is($request->user('admin'))) {
            return back()->with('error', 'You cannot change your own role or status. Use “My account” for your name and password.');
        }

        $admin->update($data);
        AdminActivity::record('admin.updated', "Changed admin {$admin->email}: {$admin->role_label}, ".($admin->is_active ? 'active' : 'not active').(! $admin->isSuper() && $admin->checks_identity ? ', may check identities' : ''), $admin);

        return back()->with('status', 'Admin saved.');
    }

    public function resetPassword(Request $request, Admin $admin): RedirectResponse
    {
        if ($admin->is($request->user('admin'))) {
            return back()->with('error', 'Change your own password under “My account”.');
        }
        $password = Str::password(16, symbols: false);
        $admin->forceFill(['password' => $password, 'two_factor' => false])->save(); // also the way back in when their email does not work
        AdminActivity::record('admin.password_reset', "Set a new password for {$admin->email}", $admin);

        return back()->with('new_password', ['email' => $admin->email, 'password' => $password]);
    }
}
