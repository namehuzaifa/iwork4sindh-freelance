<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.account', ['admin' => $request->user('admin')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'current_password' => ['nullable', 'required_with:password', 'current_password:admin'],
            'password' => ['nullable', 'confirmed', 'max:72', Password::min(10)->letters()->numbers()],
        ], ['password.confirmed' => 'Passwords do not match.', 'current_password.current_password' => 'Your current password is not correct.']);

        $changesPassword = filled($data['password'] ?? null);
        $request->user('admin')->update(['name' => $data['name']] + ($changesPassword ? ['password' => $data['password']] : []));
        AdminActivity::record('account.updated', $changesPassword ? 'Changed own password' : 'Changed own name');

        return back()->with('status', $changesPassword ? 'Saved. Other browsers that used the old password are logged out.' : 'Saved.');
    }
}
