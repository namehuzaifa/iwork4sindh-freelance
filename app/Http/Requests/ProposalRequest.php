<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Rules\TextLength;
use App\Support\FileRules;
use App\Support\RichText;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Sending a proposal. Who may apply is checked by ProposalController. */
class ProposalRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        RichText::prepare($this, ['cover_letter', 'screening_answer']);
    }

    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'currency' => ['required', Rule::in(array_keys(config('marketplace.currencies')))],
            'duration' => ['required', Rule::in(array_keys(config('marketplace.proposal_durations')))],
            'start_date' => ['required', 'date', 'after_or_equal:today', 'before:'.now()->addYear()->toDateString()],
            'cover_letter' => ['required', 'string', new TextLength(50, 5000, 'Please write at least 50 characters in your cover letter.')],
            'screening_answer' => [$project instanceof Project && $project->screening_question ? 'required' : 'nullable', 'string', new TextLength(1, 2000)],
            ...FileRules::rules(),
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validator) => FileRules::check($validator, (array) $this->file('files', []))];
    }

    public function messages(): array
    {
        return [
            'amount.*' => 'Please enter your bid.',
            'duration.*' => 'Please choose how long the work will take.',
            'start_date.required' => 'Please choose when you can start.',
            'start_date.after_or_equal' => 'The start date cannot be in the past.',
            'start_date.before' => 'Choose a start date within the next year.',
            'cover_letter.required' => 'Please write a cover letter.',
            'screening_answer.required' => 'Please answer the client’s question.',
            ...FileRules::messages(),
        ];
    }
}
