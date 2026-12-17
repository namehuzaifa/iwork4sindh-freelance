<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The person is not logged in yet here; the session only remembers which account is being confirmed. */
class VerifyEmailController extends Controller
{
    public const SEND_ERRORS = [
        'wait' => 'A code was sent a moment ago. Please check your inbox.',
        'limited' => 'Too many codes requested. Please try again in an hour.',
        'failed' => 'We could not send the email right now. Please use “Resend code” in a moment.',
    ];

    public function show(Request $request, OtpService $otp): View|RedirectResponse
    {
        $user = $this->pending($request);

        return $user
            ? view('auth.verify', ['user' => $user, 'wait' => $otp->secondsUntilResend($user)])
            : redirect()->route('login');
    }

    public function store(Request $request, OtpService $otp): RedirectResponse
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect()->route('login');
        }

        $request->validate(['code' => ['required', 'digits:6']], ['code.*' => 'Please enter the 6-digit code.']);

        $error = match ($otp->verify($user, $request->input('code'))) {
            'ok' => null,
            'wrong' => 'That code is not correct. Please check the email and try again.',
            'expired' => 'This code has expired. Please request a new one.',
            'locked' => 'Too many wrong tries. Please request a new code.',
        };
        if ($error) {
            return back()->withErrors(['code' => $error]);
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        $request->session()->forget('verify_user_id');

        return SignupController::welcome($request, $user);
    }

    public function resend(Request $request, OtpService $otp): RedirectResponse
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect()->route('login');
        }

        $result = $otp->send($user);

        return back()->with($result === 'sent' ? ['status' => 'A new code has been sent.'] : ['otp_error' => self::SEND_ERRORS[$result]]);
    }

    private function pending(Request $request): ?User
    {
        $id = $request->session()->get('verify_user_id');

        return $id ? User::whereKey($id)->whereNull('email_verified_at')->first() : null;
    }
}
