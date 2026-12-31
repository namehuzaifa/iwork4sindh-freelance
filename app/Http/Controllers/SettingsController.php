<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\VerifyEmailController;
use App\Models\User;
use App\Models\UserActivity;
use App\Notifications\EmailChanged;
use App\Services\OtpService;
use App\Support\Identity;
use App\Support\Notify;
use App\Support\Phone;
use App\Support\ProfileRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

/** Settings: account details, which emails to get, password and two-step verification. */
class SettingsController extends Controller
{
    public const TABS = ['account' => ['Account', 'bi-person'], 'notifications' => ['Notifications', 'bi-bell'], 'security' => ['Password & security', 'bi-lock']];

    public function show(Request $request): View
    {
        $tab = $request->query('tab');

        return view('settings.index', [
            'user' => $request->user(),
            'nameLocked' => Identity::locksName($request->user()),
            'tab' => array_key_exists($tab, self::TABS) ? $tab : 'account',
            'pendingEmail' => $request->session()->get('email_change'),
        ]);
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        if (Identity::locksName($request->user())) {
            $request->merge($request->user()->only(['first_name', 'last_name']));
        }
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone_country' => ProfileRules::country(),
            'phone' => ['required', 'string', 'max:25', function ($attribute, $value, $fail) use ($request) {
                if (! Phone::normalize($value, $request->input('phone_country'))) {
                    $fail('Please enter a valid mobile number for the selected country.');
                }
            }],
        ] + ProfileRules::location(), ['city.required' => 'Please choose your city.'], ['country_code' => 'country', 'phone' => 'mobile number']);

        $request->user()->forceFill([
            'first_name' => trim($data['first_name']), 'last_name' => trim($data['last_name']),
            'country_code' => $data['country_code'], 'city' => $data['city'],
            'phone_country' => $data['phone_country'], 'phone' => Phone::normalize($data['phone'], $data['phone_country']),
        ])->save();

        UserActivity::record('account.details', 'Changed the name, phone number or location');

        return to_route('settings')->with('status', 'Your account details were saved.');
    }

    /** Step 1 of a new email: a code goes to the new address. The email changes only when the code comes back. */
    public function requestEmail(Request $request, OtpService $otp): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => Str::lower(trim(is_string($request->input('email')) ? $request->input('email') : ''))]);
        $data = $request->validateWithBag('email', [
            'email' => ['required', 'email:rfc', 'max:255', Rule::notIn([$user->email]),
                Rule::unique('users')->whereNotNull('email_verified_at')->ignore($user->id)],
            'current_password' => $user->password ? ['required', 'current_password:web'] : ['exclude'],
        ], [
            'email.not_in' => 'This is already your email.',
            'email.unique' => 'Another account uses this email.',
            'current_password.*' => 'Your password is not correct.',
        ]);

        $result = $otp->send($user, 'email', $data['email']);
        // "wait" means the last code is still fresh. It counts only for the same address: the code proves that address.
        if ($result === 'wait' && $user->emailOtp()->value('target') !== $data['email']) {
            $result = 'wait_other';
        }
        if ($result !== 'sent' && $result !== 'wait') {
            $error = $result === 'wait_other' ? 'A code was sent a moment ago. Please wait a minute before asking for a code for another address.' : VerifyEmailController::SEND_ERRORS[$result];

            return to_route('settings')->withErrors(['email' => $error], 'email')->withInput();
        }
        $request->session()->put('email_change', $data['email']);

        return to_route('settings')->with('status', "We sent a 6-digit code to {$data['email']}. Enter it below to finish.");
    }

    public function confirmEmail(Request $request, OtpService $otp): RedirectResponse
    {
        $user = $request->user();
        $email = $request->session()->get('email_change');
        if (! $email) {
            return to_route('settings');
        }
        $request->validateWithBag('emailCode', ['code' => ['required', 'digits:6']], ['code.*' => 'Please enter the 6-digit code.']);
        // The code must have gone to this very address, not to another one asked for in a second browser
        $error = match ($otp->verify($user, $request->input('code'), 'email', $email)) {
            'ok' => null,
            'wrong' => 'That code is not correct. Please check the email and try again.',
            'expired' => 'This code has expired. Please ask for a new one.',
            'locked' => 'Too many wrong tries. Please ask for a new code.',
        };
        if (! $error && User::where('email', $email)->whereNotNull('email_verified_at')->whereKeyNot($user->id)->exists()) {
            $error = 'Another account started using this email. Please choose another one.';
        }
        if ($error) {
            return to_route('settings')->withErrors(['code' => $error], 'emailCode');
        }

        User::where('email', $email)->whereNull('email_verified_at')->whereKeyNot($user->id)->delete(); // an unfinished sign-up with it
        $old = $user->email;
        // A new remember token logs out "remember me" in other browsers
        $user->forceFill(['email' => $email, 'email_verified_at' => now(), 'remember_token' => Str::random(60)])->save();
        $request->session()->forget('email_change');
        UserActivity::record('account.email', "Changed the email address from {$old} to {$email}");
        try {
            Notification::route('mail', $old)->notify(new EmailChanged($user->first_name, $email));
        } catch (Throwable $e) {
            report($e);
        }

        return to_route('settings')->with('status', "Your email is now {$email}.");
    }

    public function cancelEmail(Request $request): RedirectResponse
    {
        $request->session()->forget('email_change');

        return to_route('settings');
    }

    public function updateEmails(Request $request): JsonResponse
    {
        $data = $request->validate(['group' => ['required', Rule::in(array_keys(User::EMAIL_GROUPS))], 'on' => ['required', 'boolean']]);
        $user = $request->user();
        $user->forceFill(['email_prefs' => [$data['group'] => (bool) $data['on']] + ($user->email_prefs ?? [])])->save();

        return response()->json(['message' => $data['on'] ? 'You will get these emails.' : 'You will not get these emails. They still appear under Notifications.']);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $hadPassword = (bool) $user->password;
        $data = $request->validateWithBag('password', [
            'current_password' => $hadPassword ? ['required', 'current_password:web'] : ['exclude'],
            'password' => ['required', 'confirmed', 'max:72', Password::min(8)->letters()->numbers()],
        ], ['current_password.*' => 'Your current password is not correct.', 'password.confirmed' => 'The new passwords do not match.']);

        $user->forceFill(['password' => $data['password']])->save(); // other browsers are logged out (authenticateSessions)
        Notify::passwordChanged($user, $hadPassword);
        UserActivity::record('account.password', $hadPassword ? 'Changed the password' : 'Set a password');

        return to_route('settings', ['tab' => 'security'])->with('status', $hadPassword
            ? 'Your password was changed. Any other browser where you were logged in has been logged out.'
            : 'Your password is set. You can now also log in with your email and password.');
    }

    public function updateTwoStep(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->password) {
            return to_route('settings', ['tab' => 'security'])->with('error', 'Set a password first. Two-step verification protects logging in with a password.');
        }
        $data = $request->validateWithBag('twoStep', [
            'enable' => ['required', 'boolean'],
            'current_password' => ['required', 'current_password:web'],
        ], ['current_password.*' => 'Your password is not correct.']);

        $user->forceFill(['two_factor' => (bool) $data['enable']])->save();
        UserActivity::record('account.two_step', 'Turned two-step verification '.($user->two_factor ? 'on' : 'off'));

        return to_route('settings', ['tab' => 'security'])->with('status', $user->two_factor
            ? 'Two-step verification is on. When you log in with your password, we will also email you a code.'
            : 'Two-step verification is off.');
    }
}
