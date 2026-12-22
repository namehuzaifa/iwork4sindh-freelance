<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Rules\TextLength;
use App\Support\FileRules;
use App\Support\RichText;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Posting and editing a project. Who may do it is checked by the routes and the controller. */
class ProjectRequest extends FormRequest
{
    /** The longest project length a client can type under "Other": two years. */
    public const MAX_DAYS = 730;

    protected function prepareForValidation(): void
    {
        $this->merge(['title' => Str::squish((string) $this->string('title'))]);
        RichText::prepare($this, ['description']);
        if ($this->input('budget_type') !== 'hourly') {
            $this->merge(['budget_max' => null]);
        }
    }

    public function rules(): array
    {
        $limits = config('marketplace.limits');
        $oneOf = fn (string $list) => ['required', Rule::in(array_keys(config("marketplace.{$list}")))];
        $current = $this->project()?->category_id;

        return [
            'title' => ['required', 'string', 'min:5', 'max:120'],
            // A category that was hidden later may stay on projects that already use it.
            'category' => ['required', Rule::exists('categories', 'slug')->where(fn ($q) => $q->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $current)))],
            'skills' => ['required', 'array', 'min:1', "max:{$limits['project_skills']}"],
            'skills.*' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'size' => $oneOf('project_sizes'),
            'duration' => ['required', Rule::in([...array_keys(config('marketplace.durations')), 'custom'])], // custom: "Other", in days
            'duration_days' => ['nullable', 'required_if:duration,custom', 'integer', 'min:1', 'max:'.self::MAX_DAYS],
            'experience_level' => $oneOf('levels'),
            'commitment' => $oneOf('commitments'),
            'talent_scope' => $oneOf('talent_scopes'),
            'budget_type' => $oneOf('budget_types'),
            'currency' => $oneOf('currencies'),
            'budget_min' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'budget_max' => ['nullable', 'required_if:budget_type,hourly', 'numeric', 'gte:budget_min', 'max:1000000000'],
            'description' => ['required', 'string', new TextLength(50, 5000, 'Please write at least 50 characters in the description.')],
            'screening_question' => ['nullable', 'string', 'max:300'],
            'remove_files' => ['nullable', 'array'],
            'remove_files.*' => ['integer'],
            ...FileRules::rules(),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $kept = $this->project()?->attachments()->whereNotIn('id', (array) $this->input('remove_files', []))->count() ?? 0;
            FileRules::check($validator, (array) $this->file('files', []), $kept);
        }];
    }

    public function messages(): array
    {
        return [
            'duration_days.*' => 'Please enter the number of days, from 1 to '.self::MAX_DAYS.'.',
            'budget_min.*' => 'Please enter your budget.',
            'budget_max.required_if' => 'Please enter your budget.',
            'budget_max.gte' => 'The “From” rate should be lower than “To”.',
            ...FileRules::messages(),
        ];
    }

    public function attributes(): array
    {
        return ['skills.*' => 'skill', 'talent_scope' => 'who can apply', 'size' => 'project size', 'duration' => 'project length', 'commitment' => 'weekly commitment'];
    }

    private function project(): ?Project
    {
        return $this->route('project');
    }
}
