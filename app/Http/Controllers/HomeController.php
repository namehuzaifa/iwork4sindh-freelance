<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Country;
use App\Models\FreelancerProfile;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::active()
            ->withCount(['freelancers' => fn ($q) => $q->whereHas('user', fn ($user) => $user->visible())])
            ->with(['skills' => fn ($q) => $q->approved()->orderBy('skills.id')])
            ->get();

        return view('home', [
            'categories' => $categories,
            'popular' => $categories->sortByDesc('freelancers_count')->take(5),
            'countryCount' => Country::options()->count(),
            'topTalent' => FreelancerProfile::whereHas('user', fn ($q) => $q->visible())
                ->with(['user', 'skills'])
                ->where('availability', '!=', 'unavailable')
                ->orderByDesc('strength')->latest('id')->limit(3)->get(),
        ]);
    }
}
