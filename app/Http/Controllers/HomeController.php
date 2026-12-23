<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Country;
use App\Models\FreelancerProfile;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $categories = Category::active()
            ->withCount(['projects' => fn ($q) => $q->open()->shownTo($request->user())])
            ->with(['skills' => fn ($q) => $q->approved()->orderBy('skills.id')])
            ->get();

        return view('home', [
            'categories' => $categories,
            'popular' => $categories->sortByDesc('projects_count')->take(5),
            'latestProjects' => Project::open()->shownTo($request->user())->with(Project::CARD)->latest()->latest('id')->limit(4)->get(),
            'countryCount' => Country::options()->count(),
            'topTalent' => FreelancerProfile::listed($request->user())->whereHas('user', fn ($q) => $q->visible())
                ->with(['user', 'skills'])
                ->where('availability', '!=', 'unavailable')
                ->orderByDesc('strength')->latest('id')->limit(3)->get(),
        ]);
    }
}
