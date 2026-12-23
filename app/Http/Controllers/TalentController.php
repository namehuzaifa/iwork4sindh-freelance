<?php

namespace App\Http\Controllers;

use App\Models\Category;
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

        return view('talent.index', [
            'filters' => $filters,
            'active' => $search->active($filters, $categories),
            'categoryNames' => $categories->pluck('name', 'slug')->prepend('All categories', ''),
            'found' => $search->counts($filters, $categories, $request->user()),
            'profiles' => $search->order($search->query($filters, $request->user()), $filters['sort'])->with(['user', 'skills'])->paginate(12)->withQueryString(),
        ]);
    }
}
