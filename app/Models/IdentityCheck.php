<?php

namespace App\Models;

use App\Services\IdentityFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One request to verify an identity: a CNIC or passport with a selfie. An admin compares them and approves or rejects.
 * Name, number and date of birth are encrypted. Days after the decision (identity.keep_days) they and the pictures are
 * deleted; what stays is the result, the last 4 characters of the number and a key that recognises the document again.
 */
class IdentityCheck extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    /** status => [name for admins, colour] */
    public const STATUSES = [self::PENDING => ['Waiting', 'review'], self::APPROVED => ['Verified', 'open'], self::REJECTED => ['Rejected', 'bad']];

    /** document => [name, its pictures] */
    public const DOCUMENTS = [
        'cnic' => ['CNIC', ['front' => 'CNIC, front', 'back' => 'CNIC, back']],
        'passport' => ['Passport', ['front' => 'Passport, photo page']],
    ];

    /** Why it was rejected => [short, for admins; what the person has to do] */
    public const REASONS = [
        'unreadable' => ['Document not readable', 'The picture of your document is not clear enough to read. Take it again in good light, without glare or blur.'],
        'cut_off' => ['Part of the document missing', 'A part of your document is missing in the picture. All four corners have to be visible.'],
        'not_original' => ['Photocopy, screenshot or edited', 'We need a photo of the original document, not of a photocopy or a screen.'],
        'expired' => ['Document expired', 'Your document has expired. Please use one that is still valid.'],
        'name' => ['Name differs from the account', 'The name on your account is not the name on your document. Correct it under Settings, then send your documents again.'],
        'details' => ['Number or dates differ', 'The number or a date you typed is not the one on your document.'],
        'selfie' => ['Selfie not clear', 'Your face or the document in your hand is not clear in the selfie.'],
        'face' => ['Not the same person', 'We could not tell that the person in the selfie is the person on the document.'],
    ];

    protected $fillable = ['document', 'country_code', 'full_name', 'number', 'birth_date', 'expires_on', 'files', 'consent'];

    protected $hidden = ['full_name', 'number', 'birth_date', 'number_key', 'files'];

    protected $attributes = ['status' => self::PENDING];

    protected function casts(): array
    {
        return [
            'full_name' => 'encrypted', 'number' => 'encrypted', 'birth_date' => 'encrypted',
            'expires_on' => 'date', 'files' => 'array', 'reasons' => 'array', 'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $check) {
            $check->number_key = self::keyFor($check->document, $check->country_code, $check->number);
            $check->number_end = substr(self::cleanNumber($check->number), -4);
        });
        static::deleted(fn (self $check) => app(IdentityFiles::class)->delete($check->files ?? []));
    }

    /** "42101-1234567-1" and "4210112345671" are the same number. */
    public static function cleanNumber(string $number): string
    {
        return Str::upper(preg_replace('/[^a-z0-9]/i', '', $number));
    }

    /** The same document always gives the same key. Without the APP_KEY of this site nobody can work out the number. */
    public static function keyFor(string $document, string $country, string $number): string
    {
        return hash_hmac('sha256', implode(':', [$document, $country, self::cleanNumber($number)]), (string) config('app.key'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::REJECTED;
    }

    /** Were the pictures and details deleted, some days after the decision? */
    public function isPurged(): bool
    {
        return $this->files === null;
    }

    /** Other accounts that sent the same document, the newest request of each. */
    public function sameDocument(): Builder
    {
        return static::where('number_key', $this->number_key)->where('user_id', '!=', $this->user_id)
            ->whereIn('id', static::selectRaw('max(id)')->where('number_key', $this->number_key)->groupBy('user_id'));
    }

    /** kind => name, e.g. front => "CNIC, front". */
    public function pictures(): array
    {
        return array_intersect_key(self::DOCUMENTS[$this->document][1] + ['selfie' => 'Selfie with the document'], $this->files ?? []);
    }

    /** The name on the account is not the name typed from the document. Spaces, dots and capitals do not count. */
    public function nameDiffers(): bool
    {
        $plain = fn (?string $name) => preg_replace('/[^\p{L}]/u', '', Str::lower((string) $name));

        return ! $this->isPurged() && $plain($this->full_name) !== $plain($this->user->full_name);
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? Carbon::parse($this->birth_date)->age : null;
    }

    public function getDocumentLabelAttribute(): string
    {
        return self::DOCUMENTS[$this->document][0].($this->document === 'cnic' ? '' : ' ('.Country::nameFor($this->country_code).')');
    }

    /** 42101-1234567-1, as it is printed on the card */
    public function getNumberLabelAttribute(): string
    {
        return $this->number === null ? '…'.$this->number_end
            : ($this->document === 'cnic' ? preg_replace('/^(\d{5})(\d{7})(\d)$/', '$1-$2-$3', $this->number) : $this->number);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0];
    }

    public function getStatusClassAttribute(): string
    {
        return self::STATUSES[$this->status][1];
    }
}
