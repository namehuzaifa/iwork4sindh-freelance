<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SavedProjectController extends Controller
{
    public function index(Request $request): View
    {
        if ($request->user()->isClient()) {
            return view('pages.coming-soon', ['title' => 'Saved talent']); // arrives with "Find Talent"
        }

        return view('projects.saved', [
            'projects' => $request->user()->savedProjects()
                ->where('projects.status', '!=', Project::REMOVED)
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
