<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\SignupRequest;
use App\Models\User;
use App\Services\OtpService;
use App\Support\Notify;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SignupController extends Controller
{
    public function create(Request $request): View
    {
        $google = $request->boolean('google') || old('google') ? $request->session()->get('google_signup') : null;

        return view('auth.signup', [
            'role' => old('role', $request->query('role') === User::CLIENT ? User::CLIENT : User::FREELANCER),
            'google' => $google,
            // Skip the "client or freelancer?" step when coming back with an error.
            'step' => old('role') ? 2 : 1,
        ]);
    }

    public function store(SignupRequest $request, OtpService $otp): RedirectResponse
    {
        $data = $request->validated();
        $google = $request->google();

        $user = DB::transaction(function () use ($data, $google) {
            User::where('email', $data['email'])->whereNull('email_verified_at')->delete();

            $user = new User([
                'role' => $data['role'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => $data['password'] ?? null,
                'google_id' => $google['id'] ?? null,
                'country_code' => $data['country_code'],
                'city' => $data['city'],
                'phone_country' => $data['phone_country'],
                'phone' => Phone::normalize($data['phone'], $data['phone_country']),
                'marketing_opt_in' => $data['marketing'] ?? false,
            ]);
            $user->email_verified_at = $google ? now() : null; // Google has already confirmed the address
            $user->save();

            if ($user->isClient()) {
                $user->clientProfile()->create([
                    'account_type' => empty($data['company']) ? 'individual' : 'company',
                    'display_name' => $data['company'] ?? $user->full_name,
                    'contact_name' => $user->full_name,
                ]);
            }

            return $user;
        });

        if ($google) {
            $request->session()->forget('google_signup');

            return self::welcome($request, $user);
        }

        $request->session()->put('verify_user_id', $user->id);
        $result = $otp->send($user);

        return redirect()->route('verify.show')
            ->with($result === 'sent' ? [] : ['otp_error' => VerifyEmailController::SEND_ERRORS[$result]]);
    }

    /** Where someone who is already logged in goes, e.g. from "Post a project" (which opens sign-up for visitors). */
    public static function insteadFor(Request $request): string
    {
        $user = $request->user();
        $role = $request->routeIs('signup') ? $request->query('role') : null;
        if (! in_array($role, [User::CLIENT, User::FREELANCER], true)) {
            return route('dashboard');
        }
        if ($user->role === $role) {
            return route($user->isClient() ? 'post-project' : 'freelancer.profile.edit');
        }
        $request->session()->flash('status', $user->isClient()
            ? 'You are logged in as a client. A freelancer profile needs its own account, made with another email address.'
            : 'You are logged in as a freelancer. Posting a project needs a client account, made with another email address.');

        return route('dashboard');
    }

    /** Logs a new account in and opens the first profile step. */
    public static function welcome(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        Notify::welcome($user);

        return redirect()->route($user->isFreelancer() ? 'freelancer.profile.create' : 'client.profile.edit');
    }
}
