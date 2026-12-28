<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserActivity;
use App\Services\OtpService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, OtpService $otp): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'phone_country' => ['nullable', 'string', 'size:2'],
            'password' => ['required', 'string', 'max:200'],
        ], [], ['login' => 'email or phone number']);

        $login = Str::lower(trim($data['login']));
        $key = 'login:'.$login.'|'.$request->ip();
        $ipKey = 'login-ip:'.$request->ip();
        // Per account too, whatever the address: guessing one password from many addresses stops after 10 tries
        $accountKey = 'login-account:'.(str_contains($login, '@') ? $login : (Phone::normalize($login, ($data['phone_country'] ?? null) ?: 'PK') ?? $login));
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 30) || RateLimiter::tooManyAttempts($accountKey, 10)) {
            $seconds = max(RateLimiter::availableIn($key), RateLimiter::availableIn($ipKey), RateLimiter::availableIn($accountKey), 1);
            throw ValidationException::withMessages(['login' => "Too many tries. Please wait {$seconds} seconds and try again."]);
        }

        $matches = $this->accountsWithPassword($login, $data['phone_country'] ?? null, $data['password']);

        if ($matches === []) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($ipKey, 300);
            RateLimiter::hit($accountKey, 900);
            throw ValidationException::withMessages(['login' => 'The email/phone or password is not correct.']);
        }
        if (count($matches) > 1) {
            throw ValidationException::withMessages(['login' => 'More than one account uses this phone number. Please log in with your email.']);
        }

        $user = $matches[0];
        RateLimiter::clear($key);
        RateLimiter::clear($accountKey);

        if ($user->isSuspended()) {
            throw ValidationException::withMessages(['login' => 'Your account has been suspended. Please contact support.']);
        }
        if (! $user->email_verified_at) {
            $request->session()->put('verify_user_id', $user->id);
            $otp->send($user);

            return redirect()->route('verify.show');
        }
        if ($user->two_factor) {
            return LoginCodeController::start($request, $user, $otp);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /** @return array<int, User> */
    private function accountsWithPassword(string $login, ?string $phoneCountry, string $password): array
    {
        $query = User::query()->whereNotNull('password');

        if (str_contains($login, '@')) {
            $query->where('email', $login);
        } elseif ($phone = Phone::normalize($login, $phoneCountry ?: 'PK')) {
            $query->where('phone', $phone); // a client and a freelancer account may share a number
        } else {
            return [];
        }

        $users = $query->limit(5)->get();
        if ($users->isEmpty()) {
            Hash::make($password); // same response time whether or not the account exists
        }

        $matches = $users->filter(fn (User $user) => Hash::check($password, $user->password))->values();
        if ($matches->isEmpty() && $users->isNotEmpty()) {
            // After the answer is sent, so the time it takes does not tell whether the account exists
            defer(fn () => $users->each(fn (User $user) => UserActivity::record('account.login_failed', 'Someone tried to log in with a wrong password', user: $user)))->always();
        }

        return $matches->all();
    }
}
