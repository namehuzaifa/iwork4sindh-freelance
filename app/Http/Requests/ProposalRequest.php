<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\Undertaking;
use App\Rules\TextLength;
use App\Support\FileRules;
use App\Support\Money;
use App\Support\RichText;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Sending a proposal. Who may apply is checked by ProposalController.
 * The price and timeline rules are also used when the freelancer changes the terms later.
 */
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
            ...self::termsRules($project instanceof Project ? $project : null),
            'cover_letter' => ['required', 'string', new TextLength(50, 5000, 'Please write at least 50 characters in your cover letter.')],
            'screening_answer' => [$project instanceof Project && $project->screening_question ? 'required' : 'nullable', 'string', new TextLength(1, 2000)],
            ...FileRules::rules(),
            ...Undertaking::rules(),
        ];
    }

    public function after(): array
    {
        $project = $this->route('project');

        return [
            fn (Validator $validator) => FileRules::check($validator, (array) $this->file('files', [])),
            fn (Validator $validator) => self::checkMilestones($validator, $this->all(), $project instanceof Project ? $project : null),
        ];
    }

    public function messages(): array
    {
        return [
            ...self::termsMessages(),
            'cover_letter.required' => 'Please write a cover letter.',
            'screening_answer.required' => 'Please answer the client’s question.',
            ...FileRules::messages(),
            ...Undertaking::messages(),
        ];
    }

    /**
     * The bid, its milestones and the timeline. A fixed-price bid is paid in one go ("once") or by milestones;
     * an hourly bid is a rate.
     */
    public static function termsRules(?Project $project): array
    {
        $fixed = $project?->budget_type === 'fixed';

        return [
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'currency' => ['required', Rule::in(array_keys(config('marketplace.currencies')))],
            'payment' => $fixed ? ['nullable', Rule::in(['once', 'milestones'])] : ['exclude'],
            'milestones' => ['exclude_unless:payment,milestones', 'required', 'array', 'min:1', 'max:'.config('marketplace.limits.milestones')],
            'milestones.*.title' => ['exclude_unless:payment,milestones', 'required', 'string', 'min:3', 'max:120'],
            'milestones.*.amount' => ['exclude_unless:payment,milestones', 'required', 'numeric', 'min:0.01', 'max:1000000000'],
            'milestones.*.due_on' => ['exclude_unless:payment,milestones', 'nullable', 'date', 'after_or_equal:start_date'],
            'duration' => ['required', Rule::in(array_keys(config('marketplace.proposal_durations')))],
            'start_date' => ['required', 'date', 'after_or_equal:today', 'before:'.now()->addYear()->toDateString()],
        ];
    }

    public static function termsMessages(): array
    {
        return [
            'amount.*' => 'Please enter your bid.',
            'payment.*' => 'Please choose how you want to be paid.',
            'milestones.required' => 'Add at least one milestone.',
            'milestones.max' => 'A bid can have up to '.config('marketplace.limits.milestones').' milestones.',
            'milestones.*.title.*' => 'Every milestone needs a title (at least 3 characters).',
            'milestones.*.amount.*' => 'Every milestone needs an amount greater than zero.',
            'milestones.*.due_on.after_or_equal' => 'A milestone cannot be due before your start date.',
            'duration.*' => 'Please choose how long the work will take.',
            'start_date.required' => 'Please choose when you can start.',
            'start_date.after_or_equal' => 'The start date cannot be in the past.',
            'start_date.before' => 'Choose a start date within the next year.',
        ];
    }

    /** The milestones of a fixed-price bid must add up to the bid. */
    public static function checkMilestones(Validator $validator, array $input, ?Project $project): void
    {
        if ($project?->budget_type !== 'fixed' || ($input['payment'] ?? null) !== 'milestones' || $validator->errors()->isNotEmpty()) {
            return;
        }
        $sum = collect($input['milestones'] ?? [])->sum(fn ($m) => (int) round((float) ($m['amount'] ?? 0) * 100));
        if ($sum !== (int) round((float) $input['amount'] * 100)) {
            $total = Money::format((float) $input['amount'], (string) $input['currency']);
            $validator->errors()->add('milestones', "The milestones must add up to your bid ({$total}).");
        }
    }

    /** The milestones to save from validated data: null when the bid is paid in one go or is hourly. */
    public static function milestones(array $data): ?array
    {
        if (($data['payment'] ?? null) !== 'milestones') {
            return null;
        }

        return array_map(fn ($m) => [
            'title' => Str::squish($m['title']), 'amount' => round((float) $m['amount'], 2), 'due_on' => $m['due_on'] ?? null,
        ], array_values($data['milestones']));
    }
}
