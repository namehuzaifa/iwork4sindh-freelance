<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Country;
use App\Models\FreelancerProfile;
use App\Models\Project;
use App\Models\Service;
use App\Services\ServiceSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $categories = Category::active()
            ->withCount(['projects' => fn ($q) => $q->open()->shownTo($request->user())->whereNull('for_freelancer_id')])
            ->with(['skills' => fn ($q) => $q->approved()->orderBy('skills.id')])
            ->get();

        // Full rows of three rated freelancers, or else the most complete profiles
        $talent = fn () => FreelancerProfile::listed($request->user())->whereHas('user', fn ($q) => $q->visible())
            ->where('availability', '!=', 'unavailable')->with(['user', 'skills'])->withStats();
        $rated = $talent()->ratedAtLeast(4)->bestRated()->latest('id')->limit(6)->get();

        return view('home', [
            'categories' => $categories,
            'popular' => $categories->sortByDesc('projects_count')->take(5),
            'latestProjects' => Project::open()->shownTo($request->user())->whereNull('for_freelancer_id')->with(Project::CARD)->latest()->latest('id')->limit(4)->get(),
            'countryCount' => Country::options()->count(),
            'topRated' => $rated->count() >= 3,
            'topTalent' => $rated->count() >= 3 ? $rated->take($rated->count() - $rated->count() % 3) : $talent()->orderByDesc('strength')->latest('id')->limit(3)->get(),
            'services' => site('services_page') ? app(ServiceSearch::class)->sort(Service::listed($request->user())->withStats()->with(Service::CARD), 'best')->limit(4)->get() : collect(),
        ]);
    }
}
