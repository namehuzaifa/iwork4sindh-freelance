<?php

namespace App\Services;

use App\Models\Certification;
use App\Models\Education;
use App\Models\Experience;
use App\Models\FreelancerProfile;
use App\Models\Language;
use App\Models\PortfolioItem;
use App\Support\LocalTime;
use App\Support\RichText;
use App\Support\YouTube;

/** The profile as the "Edit profile" page's script needs it. */
class FreelancerProfileData
{
    public function __construct(private ProfileStrength $strength) {}

    public function toArray(FreelancerProfile $profile): array
    {
        $profile->loadMissing(FreelancerProfile::DETAILS);
        $user = $profile->user;

        return [
            'name' => $user->full_name,
            'title' => $profile->title,
            'rate' => ['amt' => $profile->hourly_rate, 'cur' => $profile->rate_currency],
            'country' => $user->country_code,
            'city' => $user->city,
            'location' => $user->location,
            'availability' => $profile->availability,
            'availabilityLabel' => $profile->availability_label,
            'awayUntil' => $profile->away_until?->toDateString(),
            'showOnline' => $user->show_online,
            'schedule' => $profile->online_schedule,
            'scheduleLabel' => $profile->schedule_label,
            'timeZone' => LocalTime::zone($user->country_code, $user->city),
            'overview' => $profile->overview,
            'overviewHtml' => (string) RichText::html($profile->overview),
            'category' => $profile->category?->slug,
            'level' => $profile->experience_level,
            'skills' => $profile->skills->pluck('name')->all(),
            'photo' => $profile->photo_url,
            'portfolio' => $profile->portfolioItems->map(fn (PortfolioItem $i) => [
                'id' => $i->id, 'title' => $i->title, 'role' => $i->role, 'cover' => $i->cover_url, 'images' => $i->image_urls,
            ])->all(),
            'experiences' => $profile->experiences->map(fn (Experience $i) => [
                'id' => $i->id, 'title' => $i->title, 'company' => $i->company, 'country' => $i->country_code, 'city' => $i->city,
                'from' => $i->started_on, 'to' => $i->ended_on, 'current' => $i->is_current, 'summary' => $i->summary,
                'description' => $i->description, 'descriptionHtml' => (string) RichText::html($i->description),
            ])->all(),
            'educations' => $profile->educations->map(fn (Education $i) => [
                'id' => $i->id, 'school' => $i->school, 'degree' => $i->degree, 'area' => $i->area, 'from' => $i->start_year, 'to' => $i->year,
                'heading' => $i->heading, 'summary' => $i->summary,
                'description' => $i->description, 'descriptionHtml' => (string) RichText::html($i->description),
            ])->all(),
            'certifications' => $profile->certifications->map(fn (Certification $i) => [
                'id' => $i->id, 'name' => $i->name, 'issuer' => $i->issuer, 'date' => $i->issued_on, 'summary' => $i->summary,
                'fileName' => $i->file_name, 'fileUrl' => $i->file_path ? route('certificates.show', $i) : null,
            ])->all(),
            'languages' => $profile->languages->map(fn (Language $i) => ['id' => $i->id, 'name' => $i->name, 'level' => $i->level])->all(),
            'video' => $profile->video_id ? ['id' => $profile->video_id, 'url' => YouTube::address($profile->video_id)] : null,
            'links' => $profile->links ?: null,
            'visibility' => $profile->visibility,
            'preference' => $profile->project_preference ?? 'both',
            'strength' => $this->strength->for($profile),
        ];
    }
}
