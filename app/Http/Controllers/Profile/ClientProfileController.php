<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\ClientProfile;
use App\Models\UserActivity;
use App\Rules\TextLength;
use App\Services\ImageStore;
use App\Support\ProfileRules;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('client.edit', ['user' => $user, 'profile' => $user->clientProfile ?? new ClientProfile(['display_name' => $user->full_name])]);
    }

    public function update(Request $request, ImageStore $images): RedirectResponse
    {
        $user = $request->user();
        RichText::prepare($request, ['about']);
        $data = $request->validate([
            'account_type' => ['required', 'in:company,individual'],
            'display_name' => ['required', 'string', 'max:120'],
            'industry' => ['nullable', Rule::in(config('marketplace.industries'))],
            'company_size' => ['nullable', Rule::in(config('marketplace.company_sizes'))],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'about' => ['required', 'string', new TextLength(30, 3000, 'Please write at least 30 characters about your organisation.')],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_role' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', ...ImageStore::RULES],
        ] + ProfileRules::location(), [
            'display_name.required' => 'Please add your company name (or your own name).',
        ], ['country_code' => 'country', 'display_name' => 'name']);

        $isFirstTime = ! $user->hasProfile();
        $profile = $user->clientProfile ?? $user->clientProfile()->make();
        $oldLogo = $profile->logo_path;

        $profile->fill(collect($data)->except(['logo', 'country_code', 'city'])->all());
        $profile->completed_at ??= now();
        if ($request->hasFile('logo')) {
            $profile->logo_path = $images->put($request->file('logo'), 'logos', 512, 'logo');
        }
        $profile->save();
        $user->update(['country_code' => $data['country_code'], 'city' => $data['city']]);

        if ($request->hasFile('logo')) {
            $images->delete($oldLogo);
        }

        UserActivity::record($isFirstTime ? 'profile.created' : 'profile.updated', $isFirstTime ? 'Created the client profile' : 'Changed the client profile');

        return $isFirstTime
            ? redirect()->route('dashboard', ['welcome' => 1])
            : redirect()->route('clients.show', $user->slug)->with('status', 'Your profile has been saved.');
    }
}
