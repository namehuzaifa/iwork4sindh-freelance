<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Two-step verification: after the right password, a code from the person's email. Until then the session only
 * remembers which account is logging in, for 15 minutes.
 */
class LoginCodeController extends Controller
{
    /** Called by LoginController when the password was right. */
    public static function start(Request $request, User $user, OtpService $otp): RedirectResponse
    {
        $request->session()->put('login_code', ['user' => $user->id, 'remember' => $request->boolean('remember'), 'at' => now()->timestamp]);
        $otp->send($user, 'login');

        return redirect()->route('login.code');
    }

    public function show(Request $request, OtpService $otp): View|RedirectResponse
    {
        $user = $this->pending($request);

        return $user
            ? view('auth.verify', ['user' => $user, 'wait' => $otp->secondsUntilResend($user), 'login' => true])
            : redirect()->route('login')->with('status', 'Please log in again.');
    }

    public function store(Request $request, OtpService $otp): RedirectResponse
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect()->route('login')->with('status', 'Please log in again.');
        }
        $request->validate(['code' => ['required', 'digits:6']], ['code.*' => 'Please enter the 6-digit code.']);
        $error = match ($otp->verify($user, $request->input('code'), 'login')) {
            'ok' => null,
            'wrong' => 'That code is not correct. Please check the email and try again.',
            'expired' => 'This code has expired. Please request a new one.',
            'locked' => 'Too many wrong tries. Please request a new code.',
        };
        if ($error) {
            return back()->withErrors(['code' => $error]);
        }

        $remember = (bool) $request->session()->pull('login_code')['remember'];
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function resend(Request $request, OtpService $otp): RedirectResponse
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect()->route('login');
        }
        $result = $otp->send($user, 'login');

        return back()->with($result === 'sent' ? ['status' => 'A new code has been sent.'] : ['otp_error' => VerifyEmailController::SEND_ERRORS[$result]]);
    }

    private function pending(Request $request): ?User
    {
        $pending = $request->session()->get('login_code');
        if (! $pending || now()->timestamp - $pending['at'] > 15 * 60) {
            return null;
        }

        return User::whereKey($pending['user'])->where('status', 'active')->where('two_factor', true)->first();
    }
}
