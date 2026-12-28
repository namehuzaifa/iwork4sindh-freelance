<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use App\Models\UserActivity;
use App\Rules\TextLength;
use App\Support\DeclineReason;
use App\Support\Notify;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** A client invites a freelancer to send a proposal; the freelancer can decline. */
class InvitationController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $freelancer = User::visible()->where('role', User::FREELANCER)->where('slug', $slug)->whereHas('freelancerProfile')->firstOrFail();
        abort_unless($freelancer->freelancerProfile->isVisibleTo($request->user()), 404);
        RichText::prepare($request, ['message']);
        $data = $request->validateWithBag('invite', [
            'project' => ['required', 'integer'],
            'message' => ['nullable', 'string', new TextLength(0, 1000)],
        ], ['project.required' => 'Choose one of your open projects.']);
        $fail = fn (string $message) => throw ValidationException::withMessages(['project' => $message])->errorBag('invite');
        $name = $freelancer->full_name;

        $project = $request->user()->projects()->where('status', Project::OPEN)->whereNull('for_freelancer_id')->find($data['project']) ?? $fail('Choose one of your open projects.');
        if (! $project->acceptsFreelancersFrom($freelancer->country_code)) {
            $fail('This project is only for freelancers based in Pakistan.');
        }
        if ($project->proposals()->where('user_id', $freelancer->id)->where('status', '!=', Proposal::WITHDRAWN)->exists()) {
            $fail("{$name} already sent a proposal for this project.");
        }
        $invitation = Invitation::firstOrNew(['project_id' => $project->id, 'freelancer_id' => $freelancer->id]);
        if ($invitation->exists) {
            $fail($invitation->status === Invitation::DECLINED ? "{$name} declined an invitation to this project." : "{$name} is already invited to this project.");
        }
        $invitation->fill(['message' => $data['message'] ?? null])->save();
        UserActivity::record('bid.invited', "Invited {$name} to “{$project->title}”", $project);
        Notify::invited($invitation->setRelation('project', $project->setRelation('client', $request->user()))->setRelation('freelancer', $freelancer));

        // Not back(): the card's link adds ?invite=1, which would open the form again.
        return redirect($freelancer->profile_url)->with('status', "Invitation sent. {$name} can now send you a proposal for “{$project->title}”.");
    }

    /** The client of an order waits for the answer, so there "no" needs a reason. */
    public function decline(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $invitation = $user->invitations()->where('status', Invitation::PENDING)->with('project.client')->findOrFail($id);
        $order = $invitation->project->for_freelancer_id === $user->id;
        $reason = $order ? DeclineReason::from($request) : null;
        $invitation->forceFill(['status' => Invitation::DECLINED, 'decline_reason' => $reason, 'declined_at' => now()])->save();
        UserActivity::record('bid.declined', 'Declined the '.($order ? 'order' : 'invitation to')." “{$invitation->project->title}”".($reason ? ". Reason: {$reason}" : ''), $invitation->project);
        if (! $order) {
            return back()->with('status', 'Invitation declined. The client will not see it as a proposal.');
        }
        Notify::orderDeclined($invitation->setRelation('freelancer', $user));

        return redirect()->route('proposals')->with('status', "You declined the order. {$invitation->project->client->display_name} sees your reason.");
    }
}
