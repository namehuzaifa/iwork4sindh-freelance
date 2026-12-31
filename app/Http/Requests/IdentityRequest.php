<?php

namespace App\Http\Requests;

use App\Models\Country;
use App\Models\IdentityCheck;
use App\Services\IdentityFiles;
use App\Support\FileRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The document, its details and the selfie. */
class IdentityRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'number' => is_string($this->input('number')) ? IdentityCheck::cleanNumber($this->input('number')) : null,
            'full_name' => is_string($this->input('full_name')) ? trim(preg_replace('/\s+/u', ' ', $this->input('full_name'))) : null,
        ]);
    }

    public function rules(): array
    {
        $cnic = $this->input('document') === 'cnic';
        $picture = ['required', ...FileRules::file(IdentityFiles::TYPES, 10), 'dimensions:min_width=300,min_height=200,max_width=6000,max_height=6000'];

        return [
            'document' => ['required', Rule::in(array_keys(IdentityCheck::DOCUMENTS))],
            'country_code' => [$cnic ? 'nullable' : 'required', 'string', Rule::in(Country::options()->keys())],
            'full_name' => ['required', 'string', 'min:3', 'max:160'],
            'number' => ['required', 'string', $cnic ? 'regex:/^[1-9]\d{12}$/' : 'regex:/^[A-Z0-9]{5,12}$/'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
            'lifetime' => ['nullable', 'boolean'],
            'expires_on' => [$cnic && $this->boolean('lifetime') ? 'nullable' : 'required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:+30 years'],
            'front' => $picture,
            ...($cnic ? ['back' => $picture] : []),
            'selfie' => $picture,
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'document.*' => 'Please choose your document.',
            'country_code.*' => 'Please choose the country that issued your passport.',
            'full_name.*' => 'Please enter your full name exactly as it is on the document.',
            'number.*' => $this->input('document') === 'cnic' ? 'Please enter all 13 digits of your CNIC number.' : 'Please enter the passport number, letters and digits only.',
            'birth_date.*' => 'Please enter your date of birth.',
            'expires_on.after_or_equal' => 'This document has expired. Please use one that is still valid.',
            'expires_on.*' => 'Please enter the expiry date on the document.',
            'front.required' => 'Please add a photo of your document.',
            'back.required' => 'Please add a photo of the back of your CNIC.',
            'selfie.required' => 'Please take the selfie with your camera.',
            '*.extensions' => 'Please use a JPG, PNG or WebP picture.',
            '*.dimensions' => 'This picture is too small or too large. Please take a new photo.',
            '*.uploaded' => 'The picture could not be uploaded. It may be too large.',
            '*.max' => 'A picture can be up to 10 MB.',
            'consent.*' => 'Please tick this box to continue.',
        ];
    }

    /** The columns of the request, without the pictures. */
    public function details(): array
    {
        $cnic = $this->validated('document') === 'cnic';

        return [
            'document' => $this->validated('document'),
            'country_code' => $cnic ? 'PK' : $this->validated('country_code'),
            'full_name' => $this->validated('full_name'),
            'number' => $this->validated('number'),
            'birth_date' => $this->validated('birth_date'),
            'expires_on' => $cnic && $this->boolean('lifetime') ? null : $this->validated('expires_on'),
        ];
    }

    /** @return array<int, string> */
    public function pictures(): array
    {
        return array_keys(IdentityCheck::DOCUMENTS[$this->validated('document')][1] + ['selfie' => '']);
    }
}
