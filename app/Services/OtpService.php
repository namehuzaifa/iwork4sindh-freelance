<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/** 6-digit email codes for confirming a new account. Only a keyed hash of the code is stored. */
class OtpService
{
    /** @return string sent | wait | limited | failed */
    public function send(User $user): string
    {
        $otp = $user->emailOtp()->first();
        if ($otp && $this->secondsUntilResend($user) > 0) {
            return 'wait';
        }

        $key = "otp-send:{$user->email}";
        if (RateLimiter::tooManyAttempts($key, config('marketplace.otp.max_per_hour'))) {
            return 'limited';
        }
        RateLimiter::hit($key, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        EmailOtp::updateOrCreate(['user_id' => $user->id], [
            'code_hash' => $this->hash($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(config('marketplace.otp.expires_minutes')),
            'sent_at' => now(),
        ]);

        try {
            Mail::to($user->email)->send(new OtpMail($user, $code));
        } catch (Throwable $e) {
            report($e);

            return 'failed';
        }

        return 'sent';
    }

    /** @return string ok | wrong | expired | locked */
    public function verify(User $user, string $code): string
    {
        $otp = $user->emailOtp()->first();
        if (! $otp || $otp->expires_at->isPast()) {
            return 'expired';
        }

        // Count the try first, in one query, so parallel requests cannot get extra guesses.
        $counted = EmailOtp::whereKey($otp->id)
            ->where('attempts', '<', config('marketplace.otp.max_attempts'))
            ->increment('attempts');
        if (! $counted) {
            return 'locked';
        }

        if (! hash_equals($otp->code_hash, $this->hash($code))) {
            return 'wrong';
        }

        $otp->delete();

        return 'ok';
    }

    public function secondsUntilResend(User $user): int
    {
        $sentAt = $user->emailOtp()->value('sent_at');

        return $sentAt ? max(0, (int) ceil(now()->diffInSeconds($sentAt->addSeconds(config('marketplace.otp.resend_seconds')), false))) : 0;
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
