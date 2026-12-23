<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** A client keeps freelancers for later (the heart on a freelancer card). */
class SavedTalentController extends Controller
{
    public function store(Request $request, string $slug): Response
    {
        $freelancer = User::visible()->where('role', User::FREELANCER)->where('slug', $slug)->whereHas('freelancerProfile')->firstOrFail();
        abort_unless($freelancer->freelancerProfile->isVisibleTo($request->user()), 404);
        $request->user()->savedFreelancers()->syncWithoutDetaching([$freelancer->id => ['created_at' => now()]]);

        return response()->noContent();
    }

    public function destroy(Request $request, string $slug): Response
    {
        $request->user()->savedFreelancers()->detach(User::where('slug', $slug)->value('id'));

        return response()->noContent();
    }
}
