<?php

namespace App\Models;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One person's signature under the "Freelancing User Undertaking" (config/undertaking.php): the freelancer signs with
 * the bid, the client when accepting it. The form is <x-undertaking>. Never changed after signing.
 */
class Undertaking extends Model
{
    public const CREATED_AT = 'signed_at';

    public const UPDATED_AT = null;

    /** The value of the signature field when the person types their name instead of drawing. */
    public const TYPED = 'typed';

    /** The drawing area; the numbers of a drawn signature are positions in it. */
    public const WIDTH = 600;

    public const HEIGHT = 240;

    protected $fillable = ['version', 'language', 'name', 'signature', 'ip', 'user_agent'];

    protected $hidden = ['signature', 'ip', 'user_agent'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isTyped(): bool
    {
        return $this->signature === null;
    }

    /** The text by language: that of the version people sign now, or of an older one. */
    public static function document(?string $version = null): array
    {
        return config('undertaking.versions')[$version ?? config('undertaking.current')];
    }

    public static function rules(): array
    {
        return [
            'sign_agree' => ['accepted'],
            'sign_name' => ['required', 'string', 'min:3', 'max:120', 'regex:/\p{L}/u'],
            'sign_language' => ['nullable', Rule::in(array_keys(self::document()))],
            'sign_signature' => ['required', 'string', 'max:20000', function (string $attribute, mixed $value, Closure $fail) {
                if ($value !== self::TYPED && ! self::isDrawing($value)) {
                    $fail('Please draw your signature again, or choose “Type” to sign with your name.');
                }
            }],
        ];
    }

    public static function messages(): array
    {
        return [
            'sign_agree.*' => 'Please read the undertaking and tick this box to continue.',
            'sign_name.*' => 'Please write your full name.',
            'sign_signature.required' => 'Please sign: draw your signature or choose “Type”.',
            'sign_signature.max' => 'This signature is too long. Please draw it again.',
        ];
    }

    /** The signature of $user from a form checked with rules(). Not saved yet: it goes with a proposal or a contract. */
    public static function by(User $user, Request $request): self
    {
        $drawn = $request->input('sign_signature');
        $undertaking = new self([
            'version' => config('undertaking.current'),
            'language' => $request->input('sign_language') ?: 'en',
            'name' => Str::squish($request->input('sign_name')),
            'signature' => $drawn === self::TYPED ? null : $drawn,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        return $undertaking->user()->associate($user);
    }

    /** Only lines ("M10 20L11 24…") wide enough to be a signature: nothing else can get into the page as a drawing. */
    private static function isDrawing(mixed $value): bool
    {
        if (! is_string($value) || ! preg_match('/^(?:M\d{1,3} \d{1,3}(?:L\d{1,3} \d{1,3})++)++$/D', $value)) {
            return false;
        }
        preg_match_all('/[ML](\d+) /', $value, $found);

        return max($found[1]) - min($found[1]) >= 40;
    }
}
