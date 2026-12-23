<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\FreelancerProfile;
use App\Support\RichText;

class ProfileStrength
{
    /** @return array{percent: int, level: string, next: array{target: int, label: string}|null, tasks: array<int, array>} */
    public function for(FreelancerProfile $profile): array
    {
        $profile->loadMissing(FreelancerProfile::DETAILS);

        $done = [
            'photo' => (bool) $profile->photo_path,
            'title' => $profile->title && $profile->hourly_rate > 0 && $profile->user->city && $profile->user->country_code,
            'overview' => RichText::length($profile->overview) >= 100,
            'skills' => $profile->skills->count() >= 5,
            'portfolio' => $profile->portfolioItems->count() >= 3,
            'employment' => $profile->experiences->isNotEmpty(),
            'education' => $profile->educations->isNotEmpty(),
            'certs' => $profile->certifications->isNotEmpty(),
            'jobs' => Contract::where('freelancer_id', $profile->user_id)->where('status', Contract::COMPLETED)->exists(),
        ];

        $tasks = collect(config('marketplace.strength'))
            ->map(fn (array $task, string $key) => $task + ['key' => $key, 'done' => (bool) $done[$key]])
            ->values();
        $percent = (int) $tasks->where('done', true)->sum('points');

        [$level, $next] = match (true) {
            $percent >= 90 => ['All-Star', null],
            $percent >= 70 => ['Expert', ['target' => 90, 'label' => 'All-Star']],
            $percent >= 40 => ['Intermediate', ['target' => 70, 'label' => 'Expert']],
            default => ['Beginner', ['target' => 40, 'label' => 'Intermediate']],
        };

        return ['percent' => $percent, 'level' => $level, 'next' => $next, 'tasks' => $tasks->all()];
    }

    /** Recalculates and stores the percentage, so lists can sort by it. */
    public function refresh(FreelancerProfile $profile): void
    {
        $profile->unsetRelations();
        $profile->forceFill(['strength' => $this->for($profile)['percent']])->save();
    }
}
