<?php

namespace App\Http\Controllers;

use App\Models\FreelancerProfile;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** "Saved": projects for freelancers, freelancers for clients. */
class SavedProjectController extends Controller
{
    public function index(Request $request): View
    {
        if ($request->user()->isClient()) {
            return view('talent.saved', [
                'profiles' => FreelancerProfile::with(['user', 'skills'])
                    ->join('saved_freelancers', 'saved_freelancers.freelancer_id', '=', 'freelancer_profiles.user_id')
                    ->where('saved_freelancers.user_id', $request->user()->id)
                    ->listed($request->user())->whereHas('user', fn ($user) => $user->visible())
                    ->orderByDesc('saved_freelancers.created_at')->orderByDesc('freelancer_profiles.id')
                    ->select('freelancer_profiles.*')->withStats()->paginate(12),
            ]);
        }

        return view('projects.saved', [
            'projects' => $request->user()->savedProjects()->shownTo($request->user())
                ->whereNotIn('projects.status', [Project::REMOVED, Project::HIRED])
                ->whereHas('client', fn ($client) => $client->visible())
                ->with(Project::CARD)
                ->orderByPivot('created_at', 'desc')->orderByDesc('projects.id')
                ->paginate(10),
        ]);
    }

    public function store(Request $request, Project $project): Response
    {
        abort_unless($project->isVisibleTo($request->user()), 404);
        $request->user()->savedProjects()->syncWithoutDetaching([$project->id => ['created_at' => now()]]);

        return response()->noContent();
    }

    public function destroy(Request $request, Project $project): Response
    {
        $request->user()->savedProjects()->detach($project->id);

        return response()->noContent();
    }
}
