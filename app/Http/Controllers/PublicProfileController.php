<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\FreelancerProfile;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PublicProfileController extends Controller
{
    public function freelancer(Request $request, string $slug): View|RedirectResponse
    {
        $user = $this->find($slug, User::FREELANCER);
        $me = $request->user();
        if ($answer = $this->closedTo($me, $user)) {
            return $answer;
        }
        $profile = $user->freelancerProfile->load(FreelancerProfile::DETAILS);

        return view('freelancer.show', [
            'user' => $user, 'profile' => $profile, 'own' => (bool) $me?->is($user),
            'completed' => Contract::where('freelancer_id', $user->id)->where('status', Contract::COMPLETED)->count(),
            'inviteProjects' => $me?->isClient() ? $this->inviteProjects($me, $user) : collect(),
            'reviews' => $this->reviews($user),
        ]);
    }

    /** One portfolio project with all its details. */
    public function portfolio(Request $request, string $slug, int $id): View|RedirectResponse
    {
        $user = $this->find($slug, User::FREELANCER);
        if ($answer = $this->closedTo($request->user(), $user)) {
            return $answer;
        }
        $items = $user->freelancerProfile->portfolioItems;
        $at = $items->search(fn ($item) => $item->id === $id);
        abort_if($at === false, 404);

        return view('freelancer.portfolio', [
            'user' => $user, 'profile' => $user->freelancerProfile, 'item' => $items[$at], 'own' => (bool) $request->user()?->is($user),
            'previous' => $items->get($at - 1), 'next' => $items->get($at + 1),
        ]);
    }

    /** When this person may not see the profile: guests can log in first, for others it does not exist. Admins see every profile. */
    private function closedTo(?User $viewer, User $freelancer): ?RedirectResponse
    {
        $profile = $freelancer->freelancerProfile ?? abort(404);
        if ($profile->isVisibleTo($viewer) || Auth::guard('admin')->user()?->is_active) {
            return null;
        }
        abort_if($viewer || $profile->visibility === FreelancerProfile::HIDDEN, 404);

        return redirect()->guest(route('login'))->with('status', 'Log in to see this freelancer’s profile.');
    }

    public function client(Request $request, string $slug): View
    {
        $user = $this->find($slug, User::CLIENT);
        $profile = $user->clientProfile ?? abort(404);
        $own = (bool) $request->user()?->is($user);
        abort_unless($own || $profile->completed_at, 404);

        return view('client.show', [
            'user' => $user, 'profile' => $profile, 'own' => $own,
            'projects' => $user->projects()->open()->shownTo($request->user())->with(Project::CARD)->latest()->latest('id')->paginate(10),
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
