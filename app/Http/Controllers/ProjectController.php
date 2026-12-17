<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Country;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\User;
use App\Services\ProjectSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What everyone can see: "Find Work" and the project page. */
class ProjectController extends Controller
{
    public function index(Request $request, ProjectSearch $search): View
    {
        $filters = $search->filters($request);
        $user = $request->user();
        $hasMatches = $user?->isFreelancer() && $user->freelancerProfile;
        $sort = $hasMatches && $request->query('sort') !== 'recent' ? 'best' : 'recent';
        $query = $search->query($filters);

        return view('projects.index', [
            'filters' => $filters,
            'sort' => $sort,
            'hasMatches' => $hasMatches,
            'categories' => Category::active()->get(),
            'countries' => User::whereHas('projects', fn ($q) => $q->open())->whereNotNull('country_code')->distinct()->pluck('country_code')
                ->mapWithKeys(fn ($code) => [$code => Country::nameFor($code)])->sort(),
            'projects' => ($hasMatches && $sort === 'recent' ? $query->latest()->latest('id') : $search->bestFirst($query, $user))
                ->with(Project::CARD)->paginate(10)->withQueryString(),
        ]);
    }

    public function show(Request $request, Project $project): View
    {
        $user = $request->user();
        abort_unless($project->isVisibleTo($user), 404);

        return view('projects.show', [
            'project' => $project->load([...Project::CARD, 'category', 'attachments']),
            'client' => $project->client,
            'own' => $project->user_id === $user?->id,
            'posted' => $project->client->projects()->where('status', '!=', Project::REMOVED)->count(),
            'openCount' => $project->client->projects()->where('status', Project::OPEN)->count(),
            'similar' => Project::open()->whereKeyNot($project->id)->with(Project::CARD)
                ->orderByRaw('category_id = ? desc', [$project->category_id])->latest()->latest('id')->limit(2)->get(),
        ]);
    }

    /** Attachments are for signed-in people who can see the project, and for admins. */
    public function file(Request $request, ProjectAttachment $attachment): StreamedResponse|RedirectResponse
    {
        $user = $request->user();
        $isAdmin = (bool) Auth::guard('admin')->user()?->is_active;
        abort_unless($isAdmin || $attachment->project->isVisibleTo($user), 404);
        if (! $isAdmin && ! $user) {
            return redirect()->guest(route('login'));
        }
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        // Always a download, never shown in the browser: the file comes from a stranger.
        return Storage::disk('local')->download($attachment->path, $attachment->name, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
