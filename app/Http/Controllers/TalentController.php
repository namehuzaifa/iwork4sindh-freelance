<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Country;
use App\Models\User;
use App\Services\TalentSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "Find Talent": everyone can search freelancers. */
class TalentController extends Controller
{
    public function index(Request $request, TalentSearch $search): View
    {
        $filters = $search->filters($request);
        $categories = Category::active()->get();
        $countries = User::visible()->where('role', User::FREELANCER)->whereHas('freelancerProfile', fn ($q) => $q->listed($request->user()))->whereNotNull('country_code')
            ->distinct()->pluck('country_code')->mapWithKeys(fn ($code) => [$code => Country::nameFor($code)])->sort();

        return view('talent.index', [
            'filters' => $filters,
            'active' => $search->active($filters, $categories, $countries),
            'categories' => $categories,
            'countries' => $countries,
            'profiles' => $search->query($filters, $request->user())->with(['user', 'skills'])->paginate(12)->withQueryString(),
        ]);
    }
}
