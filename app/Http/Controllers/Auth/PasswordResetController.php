<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        try {
            Password::sendResetLink(['email' => Str::lower(trim($request->input('email')))]);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['email' => 'We could not send the email right now. Please try again in a few minutes.']);
        }

        // The same answer either way, so this form cannot be used to find out who has an account.
        return back()->with('status', 'If an account uses this email, a reset link is on its way. Please check your inbox and spam folder.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email', '')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'max:72', PasswordRule::min(8)->letters()->numbers()],
        ], ['password.confirmed' => 'Passwords do not match.']);
        $data['email'] = Str::lower(trim($data['email']));

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                // Opening the emailed link proves the address belongs to this person.
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
            UserActivity::record('account.password_reset', 'Set a new password with the “Forgot password” email', user: $user);
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Your password has been changed. You can log in now.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'This reset link is not valid or has expired. Please request a new one.']);
    }
}
