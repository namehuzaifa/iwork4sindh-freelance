<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\Phone;
use App\Support\ProfileRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SignupRequest extends FormRequest
{
    /** The Google account chosen a moment ago, when the form was opened through "Continue with Google". */
    public function google(): ?array
    {
        return $this->boolean('google') ? $this->session()->get('google_signup') : null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) ($this->google()['email'] ?? (is_string($this->input('email')) ? $this->input('email') : ''))))]);
    }

    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in([User::FREELANCER, User::CLIENT])],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'company' => ['nullable', 'string', 'max:120'],
            // An address that was never confirmed does not block its real owner from signing up.
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users')->whereNotNull('email_verified_at')],
            'phone_country' => ProfileRules::country(),
            'phone' => ['required', 'string', 'max:25', function ($attribute, $value, $fail) {
                if (! Phone::normalize($value, $this->input('phone_country'))) {
                    $fail('Please enter a valid mobile number for the selected country.');
                }
            }],
            'password' => $this->google() ? ['exclude'] : ['required', 'confirmed', 'max:72', Password::min(8)->letters()->numbers()],
            'marketing' => ['nullable', 'boolean'],
            'terms' => ['accepted'],
        ] + ProfileRules::location();
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email already has an account. Please log in instead.',
            'terms.accepted' => 'Please accept the Terms to continue.',
            'city.required' => 'Please choose your city.',
            'password.confirmed' => 'Passwords do not match.',
        ];
    }

    public function attributes(): array
    {
        return ['country_code' => 'country', 'phone' => 'mobile number'];
    }
}
