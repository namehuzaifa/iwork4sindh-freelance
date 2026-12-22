<?php

namespace App\Http\Requests;

use App\Rules\TextLength;
use App\Support\Money;
use App\Support\RichText;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The terms of an offer. Who may send it is checked by OfferController. */
class OfferRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['title' => Str::squish((string) $this->string('title'))]);
        RichText::prepare($this, ['scope', 'message']);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'budget_type' => ['required', Rule::in(array_keys(config('marketplace.budget_types')))],
            'currency' => ['required', Rule::in(array_keys(config('marketplace.currencies')))],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'weekly_limit' => ['exclude_unless:budget_type,hourly', 'required', 'integer', 'min:1', 'max:80'],
            'start_date' => ['required', 'date', 'after_or_equal:today', 'before:'.now()->addYear()->toDateString()],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'scope' => ['required', 'string', new TextLength(20, 5000, 'Please describe the scope of work in at least 20 characters.')],
            'message' => ['nullable', 'string', new TextLength(0, 2000)],
            'agree' => ['accepted'],
            'milestones' => ['exclude_unless:budget_type,fixed', 'required', 'array', 'min:1', 'max:'.config('marketplace.limits.milestones')],
            'milestones.*.title' => ['exclude_unless:budget_type,fixed', 'required', 'string', 'min:3', 'max:120'],
            'milestones.*.amount' => ['exclude_unless:budget_type,fixed', 'required', 'numeric', 'min:0.01', 'max:1000000000'],
            'milestones.*.due_on' => ['exclude_unless:budget_type,fixed', 'nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->input('budget_type') !== 'fixed' || $validator->errors()->isNotEmpty()) {
                return;
            }
            $sum = collect($this->input('milestones'))->sum(fn ($m) => (int) round($m['amount'] * 100));
            if ($sum !== (int) round($this->input('amount') * 100)) {
                $total = Money::format((float) $this->input('amount'), $this->input('currency'));
                $validator->errors()->add('milestones', "The milestones must add up to the offer amount ({$total}).");
            }
        }];
    }

    public function messages(): array
    {
        return [
            'amount.*' => 'Please enter the amount.',
            'weekly_limit.*' => 'Please enter a weekly limit between 1 and 80 hours.',
            'start_date.required' => 'Please choose the start date.',
            'start_date.after_or_equal' => 'The start date cannot be in the past.',
            'start_date.before' => 'Choose a start date within the next year.',
            'end_date.after_or_equal' => 'The end date must be on or after the start date.',
            'scope.required' => 'Please describe the scope of work.',
            'agree.accepted' => 'Please accept the Terms.',
            'milestones.required' => 'Add at least one milestone.',
            'milestones.max' => 'An offer can have up to '.config('marketplace.limits.milestones').' milestones.',
            'milestones.*.title.*' => 'Every milestone needs a title (at least 3 characters).',
            'milestones.*.amount.*' => 'Every milestone needs an amount greater than zero.',
            'milestones.*.due_on.after_or_equal' => 'A milestone cannot be due before the start date.',
        ];
    }
}
