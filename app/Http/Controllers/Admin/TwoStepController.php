<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminActivity;
use App\Services\AdminCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Two-step verification of admins: the code page after the password, and turning it on and off under "My account". */
class TwoStepController extends Controller
{
    public const ERRORS = [
        'wrong' => 'That code is not correct. Please check the email and try again.',
        'expired' => 'This code has expired. Please ask for a new one.',
        'locked' => 'Too many wrong tries. Please ask for a new code.',
    ];

    /** Called by AuthController when the password was right. Until the code is right, the session only remembers who is logging in. */
    public static function start(Request $request, Admin $admin, AdminCode $codes): RedirectResponse
    {
        $request->session()->put('admin_code', ['admin' => $admin->id, 'at' => now()->timestamp]);

        return self::sent($codes->send($admin, 'admin-login'), redirect()->route('admin.login.code'));
    }

    public function show(Request $request): View|RedirectResponse
    {
        $admin = $this->pending($request);

        return $admin ? view('admin.login-code', ['email' => $admin->email]) : redirect()->route('admin.login');
    }

    public function store(Request $request, AdminCode $codes): RedirectResponse
    {
        if (! $admin = $this->pending($request)) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Please log in again.']);
        }
        if ($error = $this->wrong($request, $admin, 'admin-login', $codes)) {
            return back()->withErrors(['code' => $error]);
        }
        $request->session()->forget('admin_code');

        return AuthController::enter($request, $admin);
    }

    public function resend(Request $request, AdminCode $codes): RedirectResponse
    {
        $admin = $this->pending($request);

        return $admin ? self::sent($codes->send($admin, 'admin-login'), back(), 'A new code has been sent.') : redirect()->route('admin.login');
    }

    /** "My account": the password first, then a code, which proves that emails arrive. Otherwise the admin would lock themselves out. */
    public function setup(Request $request, AdminCode $codes): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');
        $request->validateWithBag('twoStep', ['password' => ['required', 'current_password:admin']], ['password.*' => 'Your password is not correct.']);
        if ($admin->two_factor) {
            $admin->forceFill(['two_factor' => false])->save();
            AdminActivity::record('account.two_step', 'Turned two-step verification off');

            return back()->with('status', 'Two-step verification is off.');
        }
        $result = $codes->send($admin, 'admin-setup');
        $request->session()->put('admin_two_step', true);

        return self::sent($result, back(), "We sent a 6-digit code to {$admin->email}. Enter it below to finish.");
    }

    public function confirm(Request $request, AdminCode $codes): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');
        if ($error = $this->wrong($request, $admin, 'admin-setup', $codes)) {
            return back()->withErrors(['code' => $error], 'twoStep');
        }
        $request->session()->forget('admin_two_step');
        $admin->forceFill(['two_factor' => true])->save();
        AdminActivity::record('account.two_step', 'Turned two-step verification on');

        return back()->with('status', 'Two-step verification is on. When you log in, we also email you a code.');
    }

    private function wrong(Request $request, Admin $admin, string $purpose, AdminCode $codes): ?string
    {
        $code = $request->input('code');
        if (! is_string($code) || ! preg_match('/^\d{6}$/', $code)) {
            return 'Please enter the 6-digit code.';
        }

        return self::ERRORS[$codes->verify($admin, $purpose, $code)] ?? null;
    }

    private static function sent(string $result, RedirectResponse $to, ?string $done = null): RedirectResponse
    {
        return match (true) {
            $result !== 'sent' => $to->with('error', VerifyEmailController::SEND_ERRORS[$result]),
            $done !== null => $to->with('status', $done),
            default => $to,
        };
    }

    /** The admin whose password was right less than 15 minutes ago. */
    private function pending(Request $request): ?Admin
    {
        $pending = $request->session()->get('admin_code');

        return $pending && now()->timestamp - $pending['at'] <= 15 * 60
            ? Admin::whereKey($pending['admin'])->where('is_active', true)->where('two_factor', true)->first() : null;
    }
}
