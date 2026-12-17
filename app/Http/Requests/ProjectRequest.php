<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\ProjectAttachment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Posting and editing a project. Who may do it is checked by the routes and the controller. */
class ProjectRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['title' => Str::squish((string) $this->string('title'))]);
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
            'duration' => $oneOf('durations'),
            'experience_level' => $oneOf('levels'),
            'commitment' => $oneOf('commitments'),
            'talent_scope' => $oneOf('talent_scopes'),
            'budget_type' => $oneOf('budget_types'),
            'currency' => $oneOf('currencies'),
            'budget_min' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'budget_max' => ['nullable', 'required_if:budget_type,hourly', 'numeric', 'gte:budget_min', 'max:1000000000'],
            'description' => ['required', 'string', 'min:50', 'max:5000'],
            'screening_question' => ['nullable', 'string', 'max:300'],
            'files' => ['nullable', 'array', "max:{$limits['project_files']}"],
            'files.*' => ['file', 'extensions:'.implode(',', ProjectAttachment::EXTENSIONS), 'max:'.($limits['project_files_mb'] * 1024)],
            'remove_files' => ['nullable', 'array'],
            'remove_files.*' => ['integer'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $limits = config('marketplace.limits');
            $new = collect($this->file('files', []))->filter(fn ($file) => is_object($file));
            $kept = $this->project()?->attachments()->whereNotIn('id', (array) $this->input('remove_files', []))->count() ?? 0;

            if ($kept + $new->count() > $limits['project_files']) {
                $validator->errors()->add('files', "You can attach up to {$limits['project_files']} files.");
            }
            if ($new->sum(fn ($file) => $file->getSize()) > $limits['project_files_mb'] * 1024 * 1024) {
                $validator->errors()->add('files', "The files are too large. Together they can be up to {$limits['project_files_mb']} MB.");
            }
        }];
    }

    public function messages(): array
    {
        return [
            'budget_min.*' => 'Please enter your budget.',
            'budget_max.required_if' => 'Please enter your budget.',
            'budget_max.gte' => 'The “From” rate should be lower than “To”.',
            'files.max' => 'You can attach up to '.config('marketplace.limits.project_files').' files.',
            'files.*.extensions' => 'One of the files has a type we do not accept. Use PDF, Word, Excel, PowerPoint, text, image or ZIP files.',
            'files.*.max' => 'A file can be up to '.config('marketplace.limits.project_files_mb').' MB.',
            'files.*.uploaded' => 'A file could not be uploaded. It may be too large.',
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
