<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\Admin;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/** 6-digit codes to the email of an admin: to log in with two-step verification, and to turn it on. The limits are those of OtpService. */
class AdminCode
{
    /**
     * @param  string  $purpose  admin-login | admin-setup
     * @return string sent | wait | limited | failed
     */
    public function send(Admin $admin, string $purpose): string
    {
        $limits = config('marketplace.otp');
        if (! RateLimiter::attempt("admin-code-wait:{$purpose}:{$admin->id}", 1, fn () => true, $limits['resend_seconds'])) {
            return 'wait';
        }
        if (! RateLimiter::attempt("admin-code-send:{$admin->id}", $limits['max_per_hour'], fn () => true, 3600)) {
            return 'limited';
        }
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->key($admin, $purpose), $this->hash($code), now()->addMinutes($limits['expires_minutes']));
        RateLimiter::clear($this->key($admin, $purpose).':tries');
        try {
            Mail::to($admin->email)->send(new OtpMail($admin, $code, $purpose));
        } catch (Throwable $e) {
            report($e);

            return 'failed';
        }

        return 'sent';
    }

    /** @return string ok | wrong | expired | locked */
    public function verify(Admin $admin, string $purpose, string $code): string
    {
        $key = $this->key($admin, $purpose);
        $hash = Cache::get($key);
        if (! $hash) {
            return 'expired';
        }
        // Counted before it is compared, so several requests at once get no extra guesses
        if (RateLimiter::hit("{$key}:tries", 3600) > config('marketplace.otp.max_attempts')) {
            return 'locked';
        }
        if (! hash_equals($hash, $this->hash($code))) {
            return 'wrong';
        }
        Cache::forget($key);

        return 'ok';
    }

    private function key(Admin $admin, string $purpose): string
    {
        return "admin-code:{$purpose}:{$admin->id}";
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
