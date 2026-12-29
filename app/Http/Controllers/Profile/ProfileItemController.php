<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\Certification;
use App\Models\ContractFile;
use App\Models\FreelancerProfile;
use App\Models\PortfolioItem;
use App\Models\UserActivity;
use App\Services\FreelancerProfileData;
use App\Services\ImageStore;
use App\Services\ProfileStrength;
use App\Support\FileRules;
use App\Support\ProfileRules;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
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

        $item = $this->items($profile, $type)->create($this->input($request, $type, $profile));
        $this->log('Added', $type, $item);

        return $this->saved($profile, $item);
    }

    public function update(Request $request, string $type, int $id): JsonResponse
    {
        $profile = $this->profile($request);
        $item = $this->items($profile, $type)->findOrFail($id);
        $old = $item instanceof PortfolioItem ? $item->paths : [];
        $item->update($this->input($request, $type, $profile, $item));
        $this->log('Changed', $type, $item);
        if ($item instanceof PortfolioItem) {
            $this->images->delete(...array_diff($old, $item->paths)); // pictures that were taken out or replaced
        }

        return $this->saved($profile, $item);
    }

    public function destroy(Request $request, string $type, int $id): JsonResponse
    {
        $profile = $this->profile($request);
        $item = $this->items($profile, $type)->findOrFail($id);
        $item->delete();
        $this->log('Removed', $type, $item);

        if ($item instanceof PortfolioItem) {
            $this->images->delete(...$item->paths);
        }
        if ($item instanceof Certification && $item->file_path) {
            Storage::disk('local')->delete($item->file_path);
        }

        return $this->saved($profile);
    }

    /** The full-page portfolio editor: details, preview, thumbnail. */
    public function portfolioEditor(Request $request, ?int $id = null): View|RedirectResponse
    {
        $profile = $this->profile($request);
        $item = $id ? $profile->portfolioItems()->findOrFail($id) : new PortfolioItem;
        $limit = config('marketplace.limits.portfolio');
        if (! $id && $profile->portfolioItems()->count() >= $limit) {
            return redirect()->route('freelancer.profile.edit')->with('status', "You have {$limit} portfolio projects, the most a profile can show. Remove one to add another.");
        }

        return view('freelancer.portfolio-edit', [
            'item' => $item,
            'pictures' => collect($item->images ?? [])->map(fn ($path, $i) => ['name' => basename($path), 'url' => $item->image_urls[$i]])->all(),
            'cover' => max(0, (int) array_search($item->crop['image'] ?? null, $item->images ?? [], true)),
            'suggestions' => $profile->skills()->pluck('name'),
        ]);
    }

    /** Certificate files are private: only their owner and admins can open them. */
    public function certificate(Request $request, Certification $certification): StreamedResponse
    {
        $isOwner = $request->user() && $certification->profile->user_id === $request->user()->id;
        abort_unless($isOwner || Auth::guard('admin')->user()?->is_active, 404);
        abort_unless($certification->file_path, 404);

        return ContractFile::send($certification->file_path, $certification->file_name, view: true);
    }

    private function input(Request $request, string $type, FreelancerProfile $profile, ?Model $item = null): array
    {
        return match ($type) {
            'portfolio' => $this->portfolio($request, $item),
            'experiences' => $this->experience($request),
            'educations' => $this->education($request),
            'certifications' => $this->certification($request, $item),
            'languages' => $request->validate([
                'name' => ['required', 'string', 'max:60', Rule::unique('languages')->where('freelancer_profile_id', $profile->id)->ignore($item?->id)],
            ] + ProfileRules::language(), ['name.unique' => 'That language is already listed.']),
        };
    }

    private function experience(Request $request): array
    {
        RichText::prepare($request, ['description']);

        return ProfileRules::cleanExperience($request->validate(ProfileRules::experience(), [], ProfileRules::names()));
    }

    private function education(Request $request): array
    {
        RichText::prepare($request, ['description']);

        return $request->validate(ProfileRules::education(), [], ProfileRules::names());
    }

    /**
     * "images" holds new files. "order" lists every picture of the entry in the order to show them: the file name of a
     * saved one, or "new:0" for the first new file. Without it the saved pictures stay and the new ones follow.
     * "cover" is the position of the picture used for the thumbnail and "crop" the part of it to show.
     */
    private function portfolio(Request $request, ?PortfolioItem $item): array
    {
        $max = config('marketplace.limits.portfolio_images');
        RichText::prepare($request, ['description']);
        $data = $request->validate(ProfileRules::portfolio() + [
            'images' => ['nullable', 'array', "max:{$max}"],
            'images.*' => ImageStore::RULES,
            'order' => ['nullable', 'array', "max:{$max}"],
            'order.*' => ['required', 'string', 'max:100', 'distinct'],
            'cover' => ['nullable', 'integer', 'min:0'],
            'crop' => ['nullable', 'array'],
            'crop.x' => ['required_with:crop', 'numeric', 'between:-100,1'],
            'crop.y' => ['required_with:crop', 'numeric', 'between:-100,1'],
            'crop.w' => ['required_with:crop', 'numeric', 'between:0.01,100'],
        ], ['images.max' => "You can add up to {$max} pictures.", 'order.max' => "You can add up to {$max} pictures."],
            ['images.*' => 'picture', 'skills.*' => 'skill', 'url' => 'link'] + ProfileRules::names());

        $files = array_values($request->file('images') ?? []);
        $saved = $item?->images ?? [];
        $order = $request->has('order') ? ($data['order'] ?? []) : [...array_map('basename', $saved), ...array_map(fn ($i) => "new:{$i}", array_keys($files))];
        if (count($order) > $max) {
            throw ValidationException::withMessages(['images' => "You can add up to {$max} pictures."]);
        }

        $images = $this->images->arrange($saved, $files, $order, 'portfolio');
        $cover = $images[$data['cover'] ?? -1] ?? null;
        $images = array_values($images);

        return ['images' => $images] + $this->thumbnail($item, $images, $cover, $data['crop'] ?? null)
            + array_diff_key($data, array_flip(['images', 'order', 'cover', 'crop']));
    }

    /** The card's picture: cut as asked, or kept while its picture is still there, or the first picture. */
    private function thumbnail(?PortfolioItem $item, array $images, ?string $cover, ?array $crop): array
    {
        if (! $images) {
            return ['thumbnail' => null, 'crop' => null];
        }
        $old = $item?->thumbnail ? $item->crop : null;
        $new = match (true) {
            $cover && $crop => ['image' => $cover] + array_map('floatval', $crop),
            $old && in_array($old['image'], $images, true) => $old,
            default => ['image' => $images[0]] + $this->images->defaultCrop($images[0]),
        };

        return $new == $old ? [] : ['crop' => $new, 'thumbnail' => $this->images->thumbnail($new['image'], $new, 'portfolio')];
    }

    private function certification(Request $request, ?Certification $item): array
    {
        $data = $request->validate(ProfileRules::certification() + [
            'file' => ['nullable', ...FileRules::file(['pdf', 'jpg', 'jpeg', 'png', 'webp'], 5)],
        ], ['file.extensions' => 'Please choose a PDF, JPG, PNG or WebP file.', 'file.max' => 'The file can be up to 5 MB.'], ProfileRules::names());

        unset($data['file']);
        if ($file = $request->file('file')) {
            if ($item?->file_path) {
                Storage::disk('local')->delete($item->file_path);
            }
            $data['file_path'] = ContractFile::keep($file, 'certificates');
            $data['file_name'] = ContractFile::cleanName($file);
        }

        return $data;
    }

    private function log(string $verb, string $type, Model $item): void
    {
        $what = ['portfolio' => 'portfolio project', 'experiences' => 'job', 'educations' => 'education', 'certifications' => 'certificate', 'languages' => 'language'][$type];
        $name = $item->title ?? $item->name ?? $item->school ?? '';
        UserActivity::record('profile.updated', "{$verb} the {$what}".($name ? " “{$name}”" : ''));
    }

    private function items(FreelancerProfile $profile, string $type): HasMany
    {
        return $profile->{self::TYPES[$type]}();
    }

    private function profile(Request $request): FreelancerProfile
    {
        return $request->user()->freelancerProfile ?? abort(404);
    }

    private function saved(FreelancerProfile $profile, ?Model $item = null): JsonResponse
    {
        $this->strength->refresh($profile);
        $data = $this->data->toArray($profile);
        if ($item instanceof PortfolioItem) {
            // The portfolio editor goes on to the project's own page
            $request = request();
            $request->session()->flash('status', $item->wasRecentlyCreated ? 'Your project is published on your profile.' : 'Your changes are published.');
            $data['itemUrl'] = route('freelancers.portfolio', [$request->user()->slug, $item->id]);
        }

        return response()->json($data);
    }
}
