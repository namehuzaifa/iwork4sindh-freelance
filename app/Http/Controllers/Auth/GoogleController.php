<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GoogleIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GoogleController extends Controller
{
    /** Logs an existing account in, or opens the sign-up form with the name and email filled in. */
    public function store(Request $request, GoogleIdentity $google): JsonResponse
    {
        $data = $request->validate([
            'access_token' => ['required', 'string', 'max:4096'],
            'role' => ['nullable', 'in:freelancer,client'],
        ]);

        $person = $google->fromAccessToken($data['access_token']);
        if (! $person) {
            return response()->json(['message' => 'Google sign-in could not be confirmed. Please try again.'], 422);
        }

        $user = User::where('google_id', $person['id'])->first()
            ?? User::where('email', $person['email'])->whereNotNull('email_verified_at')->first();

        if (! $user) {
            $request->session()->put('google_signup', $person);

            return response()->json(['redirect' => route('signup', array_filter(['google' => 1, 'role' => $data['role'] ?? null]))]);
        }
        if ($user->isSuspended()) {
            return response()->json(['message' => 'Your account has been suspended. Please contact support.'], 403);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['google_id' => $user->google_id ?? $person['id'], 'last_login_at' => now()])->save();

        return response()->json(['redirect' => $request->session()->pull('url.intended', route('dashboard'))]);
    }
}
