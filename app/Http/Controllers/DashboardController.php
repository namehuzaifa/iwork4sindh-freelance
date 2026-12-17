<?php

namespace App\Http\Controllers;

use App\Models\FreelancerProfile;
use App\Models\Project;
use App\Models\User;
use App\Services\ProfileStrength;
use App\Services\ProjectSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ProfileStrength $strength, ProjectSearch $search): View|RedirectResponse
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
                'matches' => $search->bestFirst(Project::open(), $user)->with(Project::CARD)->limit(3)->get(),
            ]);
        }

        return $this->client($request, $user);
    }

    private function client(Request $request, User $user): View
    {
        $counts = $user->projects()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $tab = $request->query('tab') === 'closed' ? 'closed' : 'open';

        return view('client.dashboard', [
            'user' => $user,
            'tab' => $tab,
            'openCount' => (int) $counts->get(Project::OPEN, 0),
            'closedCount' => $counts->except(Project::OPEN)->sum(),
            'savedCount' => DB::table('saved_projects')->whereIn('project_id', $user->projects()->select('id'))->count(),
            'projects' => $user->projects()
                ->when($tab === 'open', fn ($q) => $q->where('status', Project::OPEN), fn ($q) => $q->where('status', '!=', Project::OPEN))
                ->latest()->latest('id')->paginate(10)->withQueryString(),
            'welcome' => $request->boolean('welcome'),
            'recommended' => FreelancerProfile::whereHas('user', fn ($q) => $q->visible())
                ->with('user')->orderByDesc('strength')->latest('id')->limit(3)->get(),
        ]);
    }
}
