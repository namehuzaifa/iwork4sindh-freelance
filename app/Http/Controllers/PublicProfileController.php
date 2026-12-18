<?php

namespace App\Http\Controllers;

use App\Models\FreelancerProfile;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicProfileController extends Controller
{
    public function freelancer(Request $request, string $slug): View
    {
        $user = $this->find($slug, User::FREELANCER);
        $profile = $user->freelancerProfile?->load(FreelancerProfile::DETAILS) ?? abort(404);
        $me = $request->user();

        return view('freelancer.show', [
            'user' => $user, 'profile' => $profile, 'own' => (bool) $me?->is($user),
            'inviteProjects' => $me?->isClient() ? $this->inviteProjects($me, $user) : collect(),
            'reviews' => $this->reviews($user),
        ]);
    }

    public function client(Request $request, string $slug): View
    {
        $user = $this->find($slug, User::CLIENT);
        $profile = $user->clientProfile ?? abort(404);
        $own = (bool) $request->user()?->is($user);
        abort_unless($own || $profile->completed_at, 404);

        return view('client.show', [
            'user' => $user, 'profile' => $profile, 'own' => $own,
            'projects' => $user->projects()->open()->with(Project::CARD)->latest()->latest('id')->paginate(10),
            'reviews' => $this->reviews($user),
        ]);
    }

    private function reviews(User $user): Collection
    {
        return $user->reviewsReceived()->visible()->with(['contract', 'reviewer.clientProfile'])->latest()->latest('id')->limit(20)->get();
    }

    /** The client's open projects, each with a note when the freelancer is already invited or applied. */
    private function inviteProjects(User $client, User $freelancer): Collection
    {
        $projects = $client->projects()->where('status', Project::OPEN)->latest()->latest('id')->get(['id', 'title', 'talent_scope']);
        $invited = Invitation::where('freelancer_id', $freelancer->id)->whereIn('project_id', $projects->modelKeys())->pluck('project_id');
        $applied = Proposal::where('user_id', $freelancer->id)->where('status', '!=', Proposal::WITHDRAWN)->whereIn('project_id', $projects->modelKeys())->pluck('project_id');

        return $projects->each(fn (Project $project) => $project->setAttribute('invite_note', match (true) {
            $applied->contains($project->id) => 'proposal received',
            $invited->contains($project->id) => 'already invited',
            ! $project->acceptsFreelancersFrom($freelancer->country_code) => 'Pakistan only',
            default => null,
        }));
    }

    private function find(string $slug, string $role): User
    {
        return User::visible()->where('role', $role)->where('slug', $slug)->firstOrFail();
    }
}
