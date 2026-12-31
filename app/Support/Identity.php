<?php

namespace App\Support;

use App\Models\IdentityCheck;
use App\Models\User;

/**
 * The rules of the identity check (KYC), from Site settings > Marketplace:
 *   off       nobody is asked and no badge is shown
 *   optional  who wants the "Identity verified" badge sends a document
 *   required  a freelancer sends it before the first bid; a contract starts only between two verified people
 * Running contracts always go on.
 */
class Identity
{
    public const MODES = ['off' => 'Off', 'optional' => 'Optional: a badge for those who want it', 'required' => 'Required to bid and to hire'];

    public static function on(): bool
    {
        return config('marketplace.identity.mode') !== 'off';
    }

    public static function required(): bool
    {
        return config('marketplace.identity.mode') === 'required';
    }

    /** Is the badge shown next to this person's name? */
    public static function badge(User $user): bool
    {
        return self::on() && $user->identity_verified_at !== null;
    }

    /** verified, pending, rejected or none */
    public static function state(User $user): string
    {
        return match (true) {
            $user->identity_verified_at !== null => 'verified',
            (bool) $user->identityCheck?->isPending() => 'pending',
            (bool) $user->identityCheck?->isRejected() => 'rejected',
            default => 'none',
        };
    }

    /** The checked name stays: otherwise someone could verify one name and then use another next to the badge. */
    public static function locksName(User $user): bool
    {
        $state = self::state($user);

        return $state === 'verified' || ($state === 'pending' && self::on());
    }

    /** Bids can be sent while the document is still being checked. */
    public static function cannotBid(User $freelancer): ?string
    {
        return self::required() && ! in_array(self::state($freelancer), ['verified', 'pending'], true)
            ? 'Please verify your identity first. You can send proposals as soon as your documents are sent.'
            : null;
    }

    /** Who still has to be verified before a contract can start: "client", "freelancer" or null. */
    public static function missingToHire(User $client, User $freelancer): ?string
    {
        return match (true) {
            ! self::required() => null,
            $client->identity_verified_at === null => 'client',
            $freelancer->identity_verified_at === null => 'freelancer',
            default => null,
        };
    }

    /** The same as a sentence for $viewer, one of the two. */
    public static function cannotHire(User $client, User $freelancer, User $viewer): ?string
    {
        $missing = self::missingToHire($client, $freelancer);
        if (! $missing) {
            return null;
        }
        $person = $missing === 'client' ? $client : $freelancer;

        return $person->is($viewer)
            ? 'Your identity has to be verified before a contract can start. Open “Identity verification” in your account menu.'
            : "The identity of {$person->display_name} is not verified yet. The contract can start as soon as it is.";
    }

    /** The sentence a person agrees to; it is saved with the request. */
    public static function consent(): string
    {
        $days = (int) config('marketplace.identity.keep_days');

        return 'These are my own documents and the details are true. I agree that the '.site('name')." team uses them to check who I am, and may confirm them with the authority that issued them. The pictures are deleted {$days} days after the decision.";
    }

    /** People waiting for a decision, for the admin panel. */
    public static function waiting(): int
    {
        return IdentityCheck::where('status', IdentityCheck::PENDING)->whereHas('user', fn ($q) => $q->where('status', 'active'))->count();
    }
}
