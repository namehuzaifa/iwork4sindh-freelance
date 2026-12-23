<?php

namespace App\Http\Requests;

use App\Rules\TextLength;
use App\Services\ImageStore;
use App\Support\RichText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Creating and editing a service. The pictures work like those of a portfolio project (ImageStore::arrange). */
class ServiceRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['title' => Str::squish((string) $this->string('title'))]);
        RichText::prepare($this, ['description', 'needs', 'faqs.*.answer']);
    }

    public function rules(): array
    {
        $limits = config('marketplace.limits');

        return [
            'title' => ['required', 'string', 'min:10', 'max:80'],
            // A category that was hidden later may stay on a service that already uses it
            'category' => ['required', Rule::exists('categories', 'slug')->where(fn ($q) => $q->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $this->current()?->category_id)))],
            'skills' => ['required', 'array', 'min:1', "max:{$limits['service_skills']}"],
            'skills.*' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'description' => ['required', 'string', new TextLength(100, 4000, 'Please write at least 100 characters about your service.')],
            'currency' => ['required', Rule::in(array_keys(config('marketplace.currencies')))],
            'packages' => ['required', 'array', 'list', 'min:1', "max:{$limits['service_packages']}"],
            'packages.*.name' => ['required', 'string', 'max:25'],
            'packages.*.description' => ['required', 'string', 'max:160'],
            'packages.*.price' => ['required', 'numeric', 'min:1', 'max:1000000000'],
            'packages.*.days' => ['required', 'integer', 'min:1', 'max:365'],
            'packages.*.revisions' => ['nullable', 'integer', 'min:0', 'max:20'], // empty: unlimited
            'packages.*.features' => ['nullable', 'array'],
            'packages.*.features.*' => ['integer', 'min:0'],                      // positions in "features"
            'features' => ['nullable', 'array', 'list', "max:{$limits['service_features']}"],
            'features.*' => ['required', 'string', 'max:60', 'distinct:ignore_case'],
            'needs' => ['nullable', 'string', new TextLength(0, 1500)],
            'faqs' => ['nullable', 'array', 'list', "max:{$limits['service_faqs']}"],
            'faqs.*.question' => ['required', 'string', 'max:150'],
            'faqs.*.answer' => ['required', 'string', new TextLength(1, 600)],
            'images' => ['nullable', 'array', "max:{$limits['service_images']}"],
            'images.*' => ImageStore::RULES,
            'order' => ['required', 'array', 'min:1', "max:{$limits['service_images']}"],
            'order.*' => ['required', 'string', 'max:100', 'distinct'],
        ];
    }

    public function messages(): array
    {
        $limits = config('marketplace.limits');

        return [
            'title.min' => 'Please write a title of at least 10 characters, for example “I will design a logo for your shop”.',
            'skills.required' => 'Add at least one skill.',
            'packages.*.name.*' => 'Every package needs a name of up to 25 characters.',
            'packages.*.description.*' => 'Say in one line what each package is (up to 160 characters).',
            'packages.*.price.*' => 'Every package needs a price.',
            'packages.*.days.*' => 'Every package needs a delivery time from 1 to 365 days.',
            'features.*.distinct' => 'Two lines under “What is included” are the same.',
            'features.*.*' => 'Every line under “What is included” needs up to 60 characters.',
            'faqs.*.question.*' => 'Every question needs up to 150 characters.',
            'faqs.*.answer.required' => 'Every question needs an answer.',
            'order.required' => 'Add at least one picture. Services with pictures get far more attention.',
            'order.max' => "You can add up to {$limits['service_images']} pictures.",
            'images.max' => "You can add up to {$limits['service_images']} pictures.",
        ];
    }

    public function attributes(): array
    {
        return ['skills.*' => 'skill', 'images.*' => 'picture'];
    }

    /** The columns to save, without the pictures and the category. */
    public function details(): array
    {
        $data = $this->validated();
        $features = array_map(fn ($name) => Str::squish($name), $data['features'] ?? []);
        $packages = array_map(fn (array $p) => [
            'name' => Str::squish($p['name']), 'description' => Str::squish($p['description']),
            'price' => round((float) $p['price'], 2), 'days' => (int) $p['days'],
            'revisions' => isset($p['revisions']) ? (int) $p['revisions'] : null,
            'features' => array_values(Arr::only($features, $p['features'] ?? [])),
        ], $data['packages']);
        $used = array_merge(...array_column($packages, 'features'));

        return [
            ...Arr::only($data, ['title', 'description', 'currency']),
            'skills' => array_map(fn ($name) => Str::squish($name), $data['skills']),
            'needs' => $data['needs'] ?? null,
            'packages' => $packages,
            'features' => array_values(array_intersect($features, $used)), // a line that is in no package says nothing
            'price_from' => min(array_column($packages, 'price')),
            'days_from' => min(array_column($packages, 'days')),
            'faqs' => array_map(fn (array $f) => ['question' => Str::squish($f['question']), 'answer' => $f['answer']], $data['faqs'] ?? []),
        ];
    }

    private function current()
    {
        return $this->route('id') ? $this->user()->services()->find($this->route('id')) : null;
    }
}
