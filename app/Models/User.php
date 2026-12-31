<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const FREELANCER = 'freelancer';

    public const CLIENT = 'client';

    /** Seen this recently (and not signed out since): "Online". Open pages tell the server every minute. */
    public const ONLINE_SECONDS = 120;

    /** Emails a person can turn off in Settings. Notifications on the site always appear. */
    public const EMAIL_GROUPS = [
        'messages' => ['Messages', 'When someone sends you a message'],
        'offers' => ['Proposals & offers', 'New proposals, offers and invitations, and answers to them'],
        'contracts' => ['Milestones & contracts', 'Submitted work, approvals, change requests, feedback and ended contracts'],
    ];

    protected $fillable = [
        'role', 'first_name', 'last_name', 'email', 'password', 'google_id',
        'country_code', 'city', 'phone_country', 'phone', 'marketing_opt_in',
    ];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'identity_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'signed_out_at' => 'datetime',
            'show_online' => 'boolean',
            'marketing_opt_in' => 'boolean',
            'email_prefs' => 'array',
            'two_factor' => 'boolean',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->email = Str::lower(trim($user->email));
            $user->slug ??= static::makeSlug("{$user->first_name} {$user->last_name}");
        });
    }

    private static function makeSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'member', 80, '');

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (static::where('slug', $slug)->exists());

        return $slug;
    }

    public function freelancerProfile(): HasOne
    {
        return $this->hasOne(FreelancerProfile::class);
    }

    public function clientProfile(): HasOne
    {
        return $this->hasOne(ClientProfile::class);
    }

    public function emailOtp(): HasOne
    {
        return $this->hasOne(EmailOtp::class);
    }

    /** Every time the person sent an identity document (KYC). */
    public function identityChecks(): HasMany
    {
        return $this->hasMany(IdentityCheck::class);
    }

    /** The newest one. Whether the identity is verified: identity_verified_at, or App\Support\Identity for the rules. */
    public function identityCheck(): HasOne
    {
        return $this->hasOne(IdentityCheck::class)->latestOfMany();
    }

    /** Projects posted by a client. */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /** Services a freelancer offers. */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    /** Projects a freelancer saved for later. */
    public function savedProjects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'saved_projects')->withPivot('created_at');
    }

    /** "Pakistan only" projects are shown to freelancers based in Pakistan. */
    public function seesPakistanOnly(): bool
    {
        return $this->isFreelancer() && $this->country_code === 'PK';
    }

    /** Read once per page: every project card asks for it. */
    public function hasSaved(Project $project): bool
    {
        return once(fn () => $this->savedProjects()->pluck('projects.id'))->contains($project->id);
    }

    /** Freelancers a client saved for later. */
    public function savedFreelancers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_freelancers', 'user_id', 'freelancer_id')->withPivot('created_at');
    }

    public function hasSavedFreelancer(User $freelancer): bool
    {
        return once(fn () => $this->savedFreelancers()->pluck('users.id'))->contains($freelancer->id);
    }

    /** Proposals a freelancer sent. */
    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class);
    }

    /** Undertakings the person signed, with a bid or when hiring. */
    public function undertakings(): HasMany
    {
        return $this->hasMany(Undertaking::class);
    }

    /** Invitations a freelancer received. */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'freelancer_id');
    }

    /** Offers a freelancer received. */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class, 'freelancer_id');
    }

    /** Feedback others left when a contract ended. */
    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    /** [average rating, number of reviews] */
    public function ratingSummary(): array
    {
        return once(function () {
            $row = $this->reviewsReceived()->visible()->selectRaw('avg(rating) as average, count(*) as total')->first();

            return [round((float) $row->average, 1), (int) $row->total];
        });
    }

    public function wantsEmail(string $group): bool
    {
        return (bool) ($this->email_prefs[$group] ?? true);
    }

    /** For the header, once per page. */
    public function unreadMessageCount(): int
    {
        return once(fn () => Conversation::unreadTotal($this));
    }

    public function unreadNotificationCount(): int
    {
        return once(fn () => $this->unreadNotifications()->count());
    }

    public function isFreelancer(): bool
    {
        return $this->role === self::FREELANCER;
    }

    public function isClient(): bool
    {
        return $this->role === self::CLIENT;
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    /**
     * The green dot: the person has a page of the site open right now (the page tells the server every minute while it is
     * on screen), has not signed out since, lets others see it, and, for a freelancer, has not set "Not available".
     */
    public function isOnline(): bool
    {
        return ($this->show_online ?? true)
            && $this->last_seen_at !== null
            && $this->last_seen_at->gt(now()->subSeconds(self::ONLINE_SECONDS))
            && ($this->signed_out_at === null || $this->last_seen_at->gt($this->signed_out_at))
            && ! $this->isAway();
    }

    /** People with a page of the site open right now, also those who hide it from others: for admins only. */
    public function scopeOnline(Builder $query): void
    {
        $query->where('last_seen_at', '>', now()->subSeconds(self::ONLINE_SECONDS))->where(fn ($q) => $q->whereNull('signed_out_at')->orWhereColumn('last_seen_at', '>', 'signed_out_at'));
    }

    /** A freelancer who set "Not available right now" in the profile. */
    public function isAway(): bool
    {
        return $this->role === self::FREELANCER && (bool) $this->freelancerProfile?->isAway();
    }

    /** "Online", "Not available until 5 Jan 2027", "Last seen 5 minutes ago" or "Offline", for the chat. */
    public function presenceLabel(): string
    {
        return match (true) {
            $this->isAway() => $this->freelancerProfile->availability_label,
            $this->isOnline() => 'Online',
            ($this->show_online ?? true) && $this->last_seen_at !== null => 'Last seen '.$this->last_seen_at->diffForHumans(),
            default => 'Offline',
        };
    }

    /** For profiles: online, away (not available) or offline, with the words to show. */
    public function presence(): array
    {
        return match (true) {
            $this->isAway() => ['state' => 'away', 'label' => $this->freelancerProfile->availability_label],
            $this->isOnline() => ['state' => 'online', 'label' => 'Online now'],
            default => ['state' => 'offline', 'label' => 'Offline'],
        };
    }

    /** True once the person has finished the profile step that follows sign-up. */
    public function hasProfile(): bool
    {
        return $this->isFreelancer()
            ? $this->freelancerProfile !== null
            : $this->clientProfile?->completed_at !== null;
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /** The name other people see: the business name for clients, the person's name for freelancers. */
    public function getDisplayNameAttribute(): string
    {
        return $this->isClient() ? ($this->clientProfile?->display_name ?: $this->full_name) : $this->full_name;
    }

    public function getInitialsAttribute(): string
    {
        return static::initialsOf($this->display_name);
    }

    public static function initialsOf(string $name): string
    {
        $initials = collect(preg_split('/\s+/u', trim($name)))->filter()->take(2)
            ->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))->implode('');

        return $initials ?: '?';
    }

    public function getCountryNameAttribute(): string
    {
        return Country::nameFor($this->country_code);
    }

    public function getLocationAttribute(): string
    {
        return implode(', ', array_filter([$this->city, $this->country_name]));
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->isFreelancer() ? $this->freelancerProfile?->photo_url : $this->clientProfile?->logo_url;
    }

    public function getProfileUrlAttribute(): string
    {
        return route($this->isFreelancer() ? 'freelancers.show' : 'clients.show', $this->slug);
    }

    public function getEditProfileUrlAttribute(): string
    {
        return route($this->isFreelancer() ? 'freelancer.profile.edit' : 'client.profile.edit');
    }

    /** Accounts that may appear on public pages. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', 'active')->whereNotNull('email_verified_at');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
