<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminActivity;
use App\Services\AdminCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('admin.login');
    }

    public function store(Request $request, AdminCode $codes): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $email = Str::lower(trim($data['email']));

        // The last one is per account, whatever the address: guessing one password from many addresses stops too
        $keys = ['admin-login:'.$email.'|'.$request->ip() => 5, 'admin-login-ip:'.$request->ip() => 20, 'admin-login-account:'.$email => 20];
        foreach ($keys as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['email' => 'Too many tries. Please wait '.RateLimiter::availableIn($key).' seconds and try again.']);
            }
        }

        if (! Auth::guard('admin')->validate(['email' => $email, 'password' => $data['password'], 'is_active' => true])) {
            foreach ($keys as $key => $max) {
                RateLimiter::hit($key, 300);
            }
            if ($admin = Admin::where('email', $email)->first()) {
                // After the answer is sent, so the time it takes does not tell which emails belong to an admin
                defer(fn () => AdminActivity::record('login_failed', 'Someone tried to log in with a wrong password', null, $admin))->always();
            }
            throw ValidationException::withMessages(['email' => 'The email or password is not correct.']);
        }

        RateLimiter::clear(array_key_first($keys));
        $admin = Admin::where('email', $email)->firstOrFail();

        return $admin->two_factor ? TwoStepController::start($request, $admin, $codes) : self::enter($request, $admin);
    }

    /** The password was right and, with two-step verification, the code too. */
    public static function enter(Request $request, Admin $admin): RedirectResponse
    {
        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();
        $admin->forceFill(['last_login_at' => now()])->save();
        AdminActivity::record('login', 'Logged in', null, $admin);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
