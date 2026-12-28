<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Service;
use App\Services\FreelancerFacts;
use App\Services\ServiceSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** What everyone can see: the list of services and the page of one service. */
class ServiceController extends Controller
{
    public function index(Request $request, ServiceSearch $search): View|RedirectResponse
    {
        if (! site('services_page')) { // services are only on the profiles
            return redirect()->route('find-talent', array_filter($request->only('q', 'cat'), 'is_string'));
        }
        $filters = $search->filters($request);
        $categories = Category::active()->get();
        $query = $search->query($filters, $request->user());

        return view('services.index', [
            'filters' => $filters,
            'active' => $search->active($filters, $categories),
            'categoryNames' => $categories->pluck('name', 'slug')->prepend('All categories', ''),
            'found' => $search->counts($filters, $categories, $request->user()),
            'services' => $search->sort($query->withStats(), $filters['sort'])->with(Service::CARD)->paginate(12)->withQueryString(),
        ]);
    }

    public function show(Request $request, FreelancerFacts $facts, string $slug): View|RedirectResponse
    {
        $service = Service::withStats()->with(Service::CARD)->where('slug', $slug)->firstOrFail();
        $seller = $service->user;
        $me = $request->user();
        $own = (bool) $me?->is($seller);
        $admin = (bool) Auth::guard('admin')->user()?->is_active;

        if (! $own && ! $admin) {
            abort_if($seller->isSuspended() || ! $seller->email_verified_at || ! $seller->freelancerProfile, 404);
            if (! $seller->freelancerProfile->isVisibleTo($me)) {
                abort_if($me || $seller->freelancerProfile->visibility === 'private', 404);

                return redirect()->guest(route('login'))->with('status', 'Log in to see this service.');
            }
            abort_if($service->isRemoved(), 404);
            if (! $service->isActive()) {
                return redirect($seller->profile_url)->with('status', "{$seller->first_name} is not offering “{$service->title}” at the moment.");
            }
        }

        return view('services.show', [
            'service' => $service, 'seller' => $seller, 'profile' => $seller->freelancerProfile, 'own' => $own,
            'facts' => $facts->for($seller),
            'reviews' => $service->reviews()->with(['contract', 'reviewer.clientProfile'])->latest()->latest('id')->limit(20)->get(),
            'more' => Service::listed($me)->where('user_id', $seller->id)->whereKeyNot($service->id)->withStats()->with(Service::CARD)->latest('id')->limit(3)->get(),
        ]);
    }
}
