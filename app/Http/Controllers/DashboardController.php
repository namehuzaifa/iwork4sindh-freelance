<?php

namespace App\Http\Controllers;

use App\Models\FreelancerProfile;
use App\Services\ProfileStrength;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ProfileStrength $strength): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasProfile()) {
            return redirect()->route($user->isFreelancer() ? 'freelancer.profile.create' : 'client.profile.edit');
        }

        if ($user->isFreelancer()) {
            return view('freelancer.dashboard', [
                'user' => $user,
                'welcome' => $request->boolean('welcome'),
                'strength' => $strength->for($user->freelancerProfile),
            ]);
        }

        return view('client.dashboard', [
            'user' => $user,
            'welcome' => $request->boolean('welcome'),
            'recommended' => FreelancerProfile::whereHas('user', fn ($q) => $q->visible())
                ->with('user')->orderByDesc('strength')->latest('id')->limit(3)->get(),
        ]);
    }
}
