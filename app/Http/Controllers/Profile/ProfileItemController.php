<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\Certification;
use App\Models\FreelancerProfile;
use App\Models\PortfolioItem;
use App\Services\FreelancerProfileData;
use App\Services\ImageStore;
use App\Services\ProfileStrength;
use App\Support\ProfileRules;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Add, edit and remove the repeating parts of a freelancer profile. Items are always looked up through the owner's profile. */
class ProfileItemController extends Controller
{
    public const TYPES = [
        'portfolio' => 'portfolioItems',
        'experiences' => 'experiences',
        'educations' => 'educations',
        'certifications' => 'certifications',
        'languages' => 'languages',
    ];

    public function __construct(
        private ImageStore $images,
        private ProfileStrength $strength,
        private FreelancerProfileData $data,
    ) {}

    public function store(Request $request, string $type): JsonResponse
    {
        $profile = $this->profile($request);
        $limit = config("marketplace.limits.{$type}");
        if ($this->items($profile, $type)->count() >= $limit) {
            throw ValidationException::withMessages([$type => "You can add up to {$limit} entries here."]);
        }

        $this->items($profile, $type)->create($this->input($request, $type, $profile));

        return $this->saved($profile);
    }

    public function update(Request $request, string $type, int $id): JsonResponse
    {
        $profile = $this->profile($request);
        $item = $this->items($profile, $type)->findOrFail($id);
        $item->update($this->input($request, $type, $profile, $item));

        return $this->saved($profile);
    }

    public function destroy(Request $request, string $type, int $id): JsonResponse
    {
        $profile = $this->profile($request);
        $item = $this->items($profile, $type)->findOrFail($id);
        $item->delete();

        if ($item instanceof PortfolioItem) {
            $this->images->delete(...($item->images ?? []));
        }
        if ($item instanceof Certification && $item->file_path) {
            Storage::disk('local')->delete($item->file_path);
        }

        return $this->saved($profile);
    }

    /** Certificate files are private: only their owner and admins can open them. */
    public function certificate(Request $request, Certification $certification): StreamedResponse
    {
        $isOwner = $request->user() && $certification->profile->user_id === $request->user()->id;
        abort_unless($isOwner || Auth::guard('admin')->user()?->is_active, 404);
        abort_unless($certification->file_path && Storage::disk('local')->exists($certification->file_path), 404);

        return Storage::disk('local')->response($certification->file_path, $certification->file_name, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function input(Request $request, string $type, FreelancerProfile $profile, ?Model $item = null): array
    {
        return match ($type) {
            'portfolio' => $this->portfolio($request, $item),
            'experiences' => ProfileRules::cleanExperience($request->validate(ProfileRules::experience(), [], ProfileRules::names())),
            'educations' => $request->validate(ProfileRules::education()),
            'certifications' => $this->certification($request, $item),
            'languages' => $request->validate([
                'name' => ['required', 'string', 'max:60', Rule::unique('languages')->where('freelancer_profile_id', $profile->id)->ignore($item?->id)],
            ] + ProfileRules::language(), ['name.unique' => 'That language is already listed.']),
        };
    }

    private function portfolio(Request $request, ?PortfolioItem $item): array
    {
        $max = config('marketplace.limits.portfolio_images');
        RichText::prepare($request, ['description']);
        $data = $request->validate(ProfileRules::portfolio() + [
            'images' => ['nullable', 'array', "max:{$max}"],
            'images.*' => ImageStore::RULES,
        ], ['images.max' => "You can add up to {$max} images."], ['images.*' => 'image']);

        unset($data['images']);
        if ($request->hasFile('images')) {
            // New pictures replace the old set.
            $data['images'] = array_map(fn ($file) => $this->images->put($file, 'portfolio', 1600, 'images'), $request->file('images'));
            $this->images->delete(...($item?->images ?? []));
        }

        return $data;
    }

    private function certification(Request $request, ?Certification $item): array
    {
        $data = $request->validate(ProfileRules::certification() + [
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ], [], ProfileRules::names());

        unset($data['file']);
        if ($file = $request->file('file')) {
            if ($item?->file_path) {
                Storage::disk('local')->delete($item->file_path);
            }
            $data['file_path'] = $file->store('certificates', 'local');
            $data['file_name'] = mb_substr(basename($file->getClientOriginalName()), -200);
        }

        return $data;
    }

    private function items(FreelancerProfile $profile, string $type): HasMany
    {
        return $profile->{self::TYPES[$type]}();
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
}
