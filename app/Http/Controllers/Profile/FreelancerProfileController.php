<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FreelancerProfile;
use App\Models\UserActivity;
use App\Services\FreelancerProfileData;
use App\Services\ImageStore;
use App\Services\ProfileStrength;
use App\Support\LinkedAccount;
use App\Support\ProfileRules;
use App\Support\RichText;
use App\Support\YouTube;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FreelancerProfileController extends Controller
{
    public function __construct(
        private ImageStore $images,
        private ProfileStrength $strength,
        private FreelancerProfileData $data,
    ) {}

    /** The 7-step wizard that follows sign-up. */
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->freelancerProfile) {
            return redirect()->route('freelancer.profile.edit');
        }

        return view('freelancer.create', ['user' => $request->user(), 'categories' => $this->categories()]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->freelancerProfile) {
            return response()->json(['redirect' => route('freelancer.profile.edit')]);
        }

        $limits = config('marketplace.limits');
        RichText::prepare($request, ['overview', 'experiences.*.description', 'educations.*.description']);
        $data = $request->validate(
            ['photo' => ['nullable', ...ImageStore::RULES]]
            + ['experiences' => ['nullable', 'array', "max:{$limits['experiences']}"]]
            + ['educations' => ['nullable', 'array', "max:{$limits['educations']}"]]
            + ['languages' => ['nullable', 'array', "max:{$limits['languages']}"]]
            + ['languages.*.name' => ['required', 'string', 'max:60', 'distinct:ignore_case']]
            + ProfileRules::category() + ProfileRules::skills() + ProfileRules::intro() + ProfileRules::overview()
            + ProfileRules::experience('experiences.*.') + ProfileRules::education('educations.*.') + ProfileRules::language('languages.*.'),
            [], ProfileRules::names(),
        );

        $photo = $request->hasFile('photo') ? $this->images->put($request->file('photo'), 'avatars', 512) : null;

        DB::transaction(function () use ($user, $data, $photo) {
            $user->forceFill(['country_code' => $data['country_code'], 'city' => $data['city'], 'show_online' => $data['show_online'] ?? true])->save();
            $profile = $user->freelancerProfile()->create($this->introColumns($data) + [
                'overview' => $data['overview'],
                'photo_path' => $photo,
            ]);
            $profile->syncSkillNames($data['skills']);
            $profile->experiences()->createMany(array_map(ProfileRules::cleanExperience(...), $data['experiences'] ?? []));
            $profile->educations()->createMany($data['educations'] ?? []);
            $profile->languages()->createMany($data['languages'] ?? []);
            $this->strength->refresh($profile);
        });

        UserActivity::record('profile.created', 'Created the freelancer profile');

        return response()->json(['redirect' => route('dashboard', ['welcome' => 1])]);
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $profile = $request->user()->freelancerProfile;

        return $profile
            ? view('freelancer.edit', [
                'user' => $request->user(), 'profile' => $this->data->toArray($profile), 'categories' => $this->categories(),
                'services' => $request->user()->services()->withStats()->with('category')->latest('id')->get(),
                'limit' => config('marketplace.limits.services'),
            ])
            : redirect()->route('freelancer.profile.create');
    }

    public function updateIntro(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        $data = $request->validate(ProfileRules::category() + ProfileRules::intro(), [], ProfileRules::names());

        DB::transaction(function () use ($profile, $data) {
            $profile->user->forceFill(['country_code' => $data['country_code'], 'city' => $data['city'], 'show_online' => $data['show_online'] ?? true])->save();
            $profile->update($this->introColumns($data));
        });

        return $this->saved($profile, 'Changed the headline, rate, availability or location');
    }

    public function updateOverview(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        RichText::prepare($request, ['overview']);
        $profile->update($request->validate(ProfileRules::overview()));

        return $this->saved($profile, 'Changed the overview');
    }

    public function updateSkills(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        $profile->syncSkillNames($request->validate(ProfileRules::skills(), [], ProfileRules::names())['skills']);

        return $this->saved($profile, 'Changed the skills');
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        $data = $request->validate(ProfileRules::settings());
        $profile->update(['visibility' => $data['visibility'], 'project_preference' => $data['project_preference'] === 'both' ? null : $data['project_preference']]);
        Cache::forget('sitemap.xml'); // a hidden profile leaves the sitemap at once

        return $this->saved($profile, 'Changed who can see the profile: '.Str::lower(config("marketplace.visibility.{$data['visibility']}.0", $data['visibility'])));
    }

    /** A YouTube link; empty removes the video. */
    public function updateVideo(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        $address = $request->validate(['video' => ['nullable', 'string', 'max:300']])['video'] ?? null;
        $id = $address ? YouTube::id($address) : null;
        if ($address && ! $id) {
            throw ValidationException::withMessages(['video' => 'Paste the link of one YouTube video, for example https://youtu.be/…']);
        }
        if ($id && $id !== $profile->video_id && ! YouTube::canBeShown($id)) {
            throw ValidationException::withMessages(['video' => 'YouTube does not let us show this video. Set it to Public or Unlisted, allow embedding, and try again.']);
        }
        $profile->update(['video_id' => $id]);

        return $this->saved($profile, $id ? 'Added or changed the introduction video' : 'Removed the introduction video');
    }

    public function updateLinks(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        $sites = config('marketplace.linked_accounts');
        $data = $request->validate(array_map(fn () => ['nullable', 'string', 'max:300'], $sites));

        $links = [];
        foreach (array_filter($data) as $site => $value) {
            $links[$site] = LinkedAccount::address($site, $value)
                ?? throw ValidationException::withMessages([$site => "This does not look like your {$sites[$site][0]} profile. Example: {$sites[$site][2]}{$sites[$site][3]}"]);
        }
        $profile->update(['links' => $links ?: null]);

        return $this->saved($profile, 'Changed the linked accounts');
    }

    public function updatePhoto(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        $request->validate(['photo' => ['required', ...ImageStore::RULES]]);

        $old = $profile->photo_path;
        $profile->update(['photo_path' => $this->images->put($request->file('photo'), 'avatars', 512)]);
        $this->images->delete($old);

        return $this->saved($profile, 'Changed the photo');
    }

    public function destroyPhoto(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        $this->images->delete($profile->photo_path);
        $profile->update(['photo_path' => null]);

        return $this->saved($profile, 'Removed the photo');
    }

    private function introColumns(array $data): array
    {
        return [
            'category_id' => Category::where('slug', $data['category'])->value('id'),
            'title' => $data['title'],
            'experience_level' => $data['experience_level'],
            'hourly_rate' => $data['hourly_rate'],
            'rate_currency' => $data['rate_currency'],
            'availability' => $data['availability'],
            'away_until' => $data['availability'] === 'unavailable' ? ($data['away_until'] ?? null) : null,
            'online_schedule' => ProfileRules::scheduleFrom($data),
        ];
    }

    private function profile(Request $request): FreelancerProfile
    {
        return $request->user()->freelancerProfile ?? abort(404);
    }

    private function saved(FreelancerProfile $profile, string $what): JsonResponse
    {
        $this->strength->refresh($profile);
        UserActivity::record('profile.updated', $what);

        return response()->json($this->data->toArray($profile));
    }

    private function categories(): Collection
    {
        return Category::active()->with(['skills' => fn ($q) => $q->approved()->orderBy('skills.id')])->get();
    }
}
