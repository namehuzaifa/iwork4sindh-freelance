<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceRequest;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Models\UserActivity;
use App\Services\ImageStore;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** A freelancer creates, edits, pauses and deletes their own services. The list is a section of "Edit profile". */
class MyServiceController extends Controller implements HasMiddleware
{
    public function __construct(private ImageStore $images) {}

    public static function middleware(): array
    {
        return [fn (Request $request, Closure $next) => $request->user()->hasProfile()
            ? $next($request)
            : redirect()->route('freelancer.profile.create')->with('status', 'Create your profile first. Clients see it next to your services.')];
    }

    /** The address of the old list, which is still in notices and bookmarks. */
    public function index(): RedirectResponse
    {
        return $this->list();
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($full = $this->full($request->user())) {
            return $this->list()->with('error', $full);
        }
        $profile = $request->user()->freelancerProfile;

        return $this->form($request, new Service(['category_id' => $profile->category_id, 'currency' => $profile->rate_currency]));
    }

    public function store(ServiceRequest $request): JsonResponse
    {
        if ($full = $this->full($request->user())) {
            abort(422, $full);
        }

        return $this->save($request, $request->user()->services()->make(), 'Your service is live on your profile. You can also share its link.');
    }

    public function edit(Request $request, int $id): View|RedirectResponse
    {
        $service = $request->user()->services()->findOrFail($id);
        if ($service->isRemoved()) {
            return $this->list()->with('error', 'Our team removed this service, so it cannot be changed.');
        }

        return $this->form($request, $service);
    }

    public function update(ServiceRequest $request, int $id): JsonResponse
    {
        $service = $request->user()->services()->findOrFail($id);
        abort_if($service->isRemoved(), 403, 'Our team removed this service, so it cannot be changed.');

        return $this->save($request, $service, 'Your changes are live.');
    }

    /** Pause: clients no longer find or order it. Orders that were already sent stay. */
    public function toggle(Request $request, int $id): RedirectResponse
    {
        $service = $request->user()->services()->whereIn('status', [Service::ACTIVE, Service::PAUSED])->findOrFail($id);
        $service->forceFill(['status' => $service->isActive() ? Service::PAUSED : Service::ACTIVE])->save();
        UserActivity::record('service.updated', ($service->isActive() ? 'Took live' : 'Paused')." the service “{$service->title}”", $service);

        return $this->list()->with('service_status', $service->isActive() ? "“{$service->title}” is live again." : "“{$service->title}” is paused. Clients cannot find or order it.");
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $service = $request->user()->services()->findOrFail($id);
        $service->delete();
        UserActivity::record('service.deleted', "Deleted the service “{$service->title}”");
        $this->images->delete(...$service->paths);

        return $this->list()->with('service_status', "“{$service->title}” is deleted. Orders you already have are not affected.");
    }

    private function list(): RedirectResponse
    {
        return redirect()->to(route('freelancer.profile.edit').'#sec-services');
    }

    private function save(ServiceRequest $request, Service $service, string $message): JsonResponse
    {
        $old = $service->paths;
        $first = $service->images[0] ?? null;
        $images = array_values($this->images->arrange($service->images ?? [], $request->file('images') ?? [], $request->validated('order'), 'services'));
        if (! $images) {
            throw ValidationException::withMessages(['images' => 'Add at least one picture.']);
        }
        $service->fill($request->details() + ['images' => $images]);
        $service->category()->associate(Category::where('slug', $request->validated('category'))->firstOrFail());
        if ($images[0] !== $first) {
            $service->thumbnail = $this->images->thumbnail($images[0], $this->images->defaultCrop($images[0]), 'services');
        }
        $service->save();
        UserActivity::record($service->wasRecentlyCreated ? 'service.created' : 'service.updated', ($service->wasRecentlyCreated ? 'Added' : 'Changed')." the service “{$service->title}”", $service);
        $this->images->delete(...array_diff($old, $service->paths)); // pictures that were taken out or replaced
        $request->session()->flash('status', $service->status === Service::PAUSED ? 'Your changes are saved. The service is still paused.' : $message);

        return response()->json(['redirect' => $service->url]);
    }

    private function form(Request $request, Service $service): View
    {
        return view('services.form', [
            'service' => $service,
            'categories' => Category::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $service->category_id))
                ->orderBy('sort_order')->orderBy('name')->with(['skills' => fn ($q) => $q->approved()->orderBy('skills.id')])->get(),
            'mySkills' => $request->user()->freelancerProfile->skills->pluck('name'),
        ]);
    }

    private function full(User $user): ?string
    {
        $limit = config('marketplace.limits.services');

        return $user->services()->count() >= $limit ? "You have {$limit} services, the most one freelancer can offer. Delete one to add another." : null;
    }
}
