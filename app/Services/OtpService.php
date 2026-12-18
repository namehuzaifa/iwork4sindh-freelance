<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * 6-digit email codes: to confirm a new account, to log in with two-step verification and to confirm a new email address.
 * One code per account at a time. Only a keyed hash of the code is stored.
 */
class OtpService
{
    /**
     * @param  string  $purpose  signup | login | email
     * @param  string|null  $to  another address than the account's: the new address when the email changes
     * @return string sent | wait | limited | failed
     */
    public function send(User $user, string $purpose = 'signup', ?string $to = null): string
    {
        $to ??= $user->email;
        $otp = $user->emailOtp()->first();
        if ($otp && $otp->purpose === $purpose && $this->secondsUntilResend($user) > 0) {
            return 'wait';
        }

        $key = "otp-send:{$to}";
        if (RateLimiter::tooManyAttempts($key, config('marketplace.otp.max_per_hour'))) {
            return 'limited';
        }
        RateLimiter::hit($key, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        EmailOtp::updateOrCreate(['user_id' => $user->id], [
            'purpose' => $purpose,
            'target' => Str::lower($to),
            'code_hash' => $this->hash($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(config('marketplace.otp.expires_minutes')),
            'sent_at' => now(),
        ]);

        try {
            Mail::to($to)->send(new OtpMail($user, $code, $purpose));
        } catch (Throwable $e) {
            report($e);

            return 'failed';
        }

        return 'sent';
    }

    /**
     * @param  string|null  $to  for a new email: the address the code must have been sent to
     * @return string ok | wrong | expired | locked
     */
    public function verify(User $user, string $code, string $purpose = 'signup', ?string $to = null): string
    {
        $otp = $user->emailOtp()->first();
        if (! $otp || $otp->purpose !== $purpose || $otp->expires_at->isPast() || ($to !== null && $otp->target !== Str::lower($to))) {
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
