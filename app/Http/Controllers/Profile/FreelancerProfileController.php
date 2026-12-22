<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FreelancerProfile;
use App\Services\FreelancerProfileData;
use App\Services\ImageStore;
use App\Services\ProfileStrength;
use App\Support\ProfileRules;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        RichText::prepare($request, ['overview']);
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

        return response()->json(['redirect' => route('dashboard', ['welcome' => 1])]);
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $profile = $request->user()->freelancerProfile;

        return $profile
            ? view('freelancer.edit', ['user' => $request->user(), 'profile' => $this->data->toArray($profile), 'categories' => $this->categories()])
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

        return $this->saved($profile);
    }

    public function updateOverview(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        RichText::prepare($request, ['overview']);
        $profile->update($request->validate(ProfileRules::overview()));

        return $this->saved($profile);
    }

    public function updateSkills(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        $profile->syncSkillNames($request->validate(ProfileRules::skills(), [], ProfileRules::names())['skills']);

        return $this->saved($profile);
    }

    public function updatePhoto(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        $request->validate(['photo' => ['required', ...ImageStore::RULES]]);

        $old = $profile->photo_path;
        $profile->update(['photo_path' => $this->images->put($request->file('photo'), 'avatars', 512)]);
        $this->images->delete($old);

        return $this->saved($profile);
    }

    public function destroyPhoto(Request $request): JsonResponse
    {
        $profile = $this->profile($request);
        $this->images->delete($profile->photo_path);
        $profile->update(['photo_path' => null]);

        return $this->saved($profile);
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

    private function saved(FreelancerProfile $profile): JsonResponse
    {
        $this->strength->refresh($profile);

        return response()->json($this->data->toArray($profile));
    }

    private function categories(): Collection
    {
        return Category::active()->with(['skills' => fn ($q) => $q->approved()->orderBy('skills.id')])->get();
    }
}
