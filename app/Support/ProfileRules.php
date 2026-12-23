<?php

namespace App\Support;

use App\Models\Country;
use App\Rules\TextLength;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Validation shared by the sign-up wizard and the "Edit profile" page. */
class ProfileRules
{
    public const MONTH = 'date_format:Y-m';

    public static function country(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', Rule::in(Country::options()->keys())];
    }

    public static function location(): array
    {
        return ['country_code' => self::country(), 'city' => ['required', 'string', 'max:120']];
    }

    public static function intro(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'hourly_rate' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'rate_currency' => ['required', Rule::in(array_keys(config('marketplace.currencies')))],
            'availability' => ['required', Rule::in(array_keys(config('marketplace.availability')))],
            // "Not available right now" may say when the freelancer is back; that day the profile is available again
            'away_until' => ['nullable', 'date', 'after:today', 'before:+1 year'],
            'show_online' => ['nullable', 'boolean'],
            // Online hours are optional, but a half-filled schedule means nothing.
            'schedule' => ['nullable', 'array', self::schedule()],
            'schedule.days' => ['nullable', 'array', 'max:7'],
            'schedule.days.*' => ['integer', 'between:0,6', 'distinct'],
            'schedule.start' => ['nullable', 'date_format:H:i'],
            'schedule.end' => ['nullable', 'date_format:H:i'],
            'schedule.timezone' => ['nullable', 'timezone:all_with_bc'],
        ] + self::location();
    }

    private static function schedule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $days = $value['days'] ?? [];
            $start = $value['start'] ?? null;
            $end = $value['end'] ?? null;
            if (($days || $start || $end) && (! $days || ! $start || ! $end || $start === $end)) {
                $fail('For typical online hours, choose at least one day and different start and end times.');
            }
        };
    }

    /** Reads the schedule out of validated input; null when the person left it empty. */
    public static function scheduleFrom(array $data): ?array
    {
        $schedule = $data['schedule'] ?? [];
        if (empty($schedule['days'])) {
            return null;
        }

        return [
            'days' => array_map('intval', array_values($schedule['days'])),
            'start' => $schedule['start'],
            'end' => $schedule['end'],
            'timezone' => $schedule['timezone'] ?? LocalTime::zone($data['country_code'] ?? null, $data['city'] ?? null) ?? config('app.timezone'),
        ];
    }

    public static function overview(): array
    {
        return ['overview' => ['required', 'string', new TextLength(100, 5000, 'Please write at least 100 characters in your overview.')]];
    }

    public static function category(): array
    {
        return [
            'category' => ['required', Rule::exists('categories', 'slug')->where('is_active', true)],
            'experience_level' => ['required', Rule::in(array_keys(config('marketplace.levels')))],
        ];
    }

    public static function skills(): array
    {
        $limits = config('marketplace.limits');

        return [
            'skills' => ['required', 'array', "min:{$limits['skills_min']}", "max:{$limits['skills_max']}"],
            'skills.*' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
        ];
    }

    /** "Profile settings": who can see the profile and which projects the freelancer looks for. */
    public static function settings(): array
    {
        return [
            'visibility' => ['required', Rule::in(array_keys(config('marketplace.visibility')))],
            'project_preference' => ['required', Rule::in(array_keys(config('marketplace.project_preferences')))],
        ];
    }

    public static function portfolio(): array
    {
        $limits = config('marketplace.limits');

        return [
            'title' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', new TextLength(0, 3000)],
            'skills' => ['nullable', 'array', "max:{$limits['portfolio_skills']}"],
            'skills.*' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'url' => ['nullable', 'url:http,https', 'max:500'],
        ];
    }

    public static function experience(string $prefix = ''): array
    {
        return [
            "{$prefix}title" => ['required', 'string', 'max:120'],
            "{$prefix}company" => ['required', 'string', 'max:120'],
            "{$prefix}country_code" => self::country(false),
            "{$prefix}city" => ['nullable', 'string', 'max:120'],
            "{$prefix}started_on" => ['nullable', self::MONTH, 'before_or_equal:now'],
            "{$prefix}ended_on" => ['nullable', self::MONTH, "after_or_equal:{$prefix}started_on"],
            "{$prefix}is_current" => ['nullable', 'boolean'],
            "{$prefix}description" => ['nullable', 'string', new TextLength(0, 2000)],
        ];
    }

    /** A current job has no end date. */
    public static function cleanExperience(array $item): array
    {
        $item['is_current'] = (bool) ($item['is_current'] ?? false);
        if ($item['is_current']) {
            $item['ended_on'] = null;
        }

        return $item;
    }

    public static function education(string $prefix = ''): array
    {
        return [
            "{$prefix}school" => ['required', 'string', 'max:160'],
            "{$prefix}degree" => ['nullable', 'string', 'max:160'],
            "{$prefix}area" => ['nullable', 'string', 'max:160'],
            "{$prefix}start_year" => ['nullable', 'integer', 'between:1950,'.date('Y')],
            "{$prefix}year" => ['nullable', 'integer', 'between:1950,'.(date('Y') + 10), self::notBeforeStart()],
            "{$prefix}description" => ['nullable', 'string', new TextLength(0, 1000)],
        ];
    }

    /** The rule gte:start_year would also fail when the start year is empty. */
    private static function notBeforeStart(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $start = request()->input(Str::beforeLast($attribute, 'year').'start_year');
            if (is_numeric($start) && $value < $start) {
                $fail('The end year cannot be before the start year.');
            }
        };
    }

    public static function certification(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'issuer' => ['nullable', 'string', 'max:160'],
            'issued_on' => ['nullable', self::MONTH, 'before_or_equal:now'],
        ];
    }

    public static function language(string $prefix = ''): array
    {
        return [
            "{$prefix}name" => ['required', 'string', 'max:60'],
            "{$prefix}level" => ['required', Rule::in(config('marketplace.language_levels'))],
        ];
    }

    /** Friendlier field names for error messages. */
    public static function names(): array
    {
        return [
            'country_code' => 'country', 'hourly_rate' => 'hourly rate', 'rate_currency' => 'currency',
            'experiences.*.title' => 'job title', 'experiences.*.company' => 'company',
            'experiences.*.started_on' => 'start month', 'experiences.*.ended_on' => 'end month',
            'educations.*.school' => 'school', 'educations.*.year' => 'end year', 'educations.*.start_year' => 'start year', 'year' => 'end year', 'start_year' => 'start year',
            'languages.*.name' => 'language', 'languages.*.level' => 'proficiency',
            'skills.*' => 'skill', 'started_on' => 'start month', 'ended_on' => 'end month', 'issued_on' => 'issue date',
            'away_until' => 'date you are available again', 'show_online' => 'online status',
        ];
    }
}
