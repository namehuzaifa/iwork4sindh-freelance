<?php

namespace App\Http\Controllers;

use App\Models\FreelancerProfile;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicProfileController extends Controller
{
    public function freelancer(Request $request, string $slug): View
    {
        $user = $this->find($slug, User::FREELANCER);
        $profile = $user->freelancerProfile?->load(FreelancerProfile::DETAILS) ?? abort(404);

        return view('freelancer.show', ['user' => $user, 'profile' => $profile, 'own' => (bool) $request->user()?->is($user)]);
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
        ]);
    }

    private function find(string $slug, string $role): User
    {
        return User::visible()->where('role', $role)->where('slug', $slug)->firstOrFail();
    }
}
