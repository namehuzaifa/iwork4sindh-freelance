<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\Service;
use App\Models\User;
use App\Models\UserActivity;
use App\Rules\TextLength;
use App\Support\FileRules;
use App\Support\Notify;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * A client orders a package: it becomes a project only that freelancer sees, with an invitation to send the bid.
 * The contract starts the usual way, when the client accepts the bid.
 */
class ServiceOrderController extends Controller
{
    public function create(Request $request, string $slug): View|RedirectResponse
    {
        if (! $request->user()->hasProfile()) {
            return redirect()->route('client.profile.edit')->with('status', 'Complete your client profile first. The freelancer sees it next to your order.');
        }
        $service = $this->service($request->user(), $slug);
        if ($stop = $this->cannotOrder($request->user(), $service)) {
            return $stop;
        }

        return view('services.order', [
            'service' => $service, 'seller' => $service->user,
            'chosen' => isset($service->packages[$request->integer('package')]) ? $request->integer('package') : 0,
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $client = $request->user();
        abort_unless($client->hasProfile(), 403, 'Complete your client profile first.');
        $service = $this->service($client, $slug);
        RichText::prepare($request, ['brief']);
        $data = Validator::make($request->all(), [
            'package' => ['required', 'integer', 'between:0,'.(count($service->packages) - 1)],
            'brief' => ['required', 'string', new TextLength(30, 5000, 'Please write at least 30 characters about what you need.')],
            ...FileRules::rules(),
        ], [
            'package.*' => 'Please choose a package.', 'brief.required' => 'Please tell the freelancer what you need.', ...FileRules::messages(),
        ])->after(fn ($validator) => FileRules::check($validator, (array) $request->file('files', [])))->validate();
        $package = $service->packages[(int) $data['package']];

        $result = DB::transaction(function () use ($client, $service, $package, $data) {
            Service::whereKey($service->id)->lockForUpdate()->first(); // one order at a time, even with two clicks
            if ($stop = $this->cannotOrder($client, $service)) {
                return $stop;
            }
            $project = $client->projects()->make([
                'category_id' => $service->category_id, 'title' => "{$service->title} ({$package['name']})", 'description' => $data['brief'],
                'budget_type' => 'fixed', 'currency' => $service->currency, 'budget_min' => $package['price'],
                'size' => 'small', 'duration' => Project::durationFor($package['days']), 'duration_days' => $package['days'],
                'experience_level' => $service->user->freelancerProfile->experience_level, 'commitment' => 'part_time', 'talent_scope' => 'worldwide',
            ]);
            $project->forceFill([
                'service_id' => $service->id, 'for_freelancer_id' => $service->user_id,
                'package' => ['service' => $service->title, 'currency' => $service->currency] + $package,
            ])->save();
            $project->syncSkillNames($service->skills);
            $project->attachments()->createMany(array_map(
                fn (UploadedFile $file) => ProjectAttachment::fromUpload($file, 'project-files'), $data['files'] ?? []
            ));

            return Invitation::create(['project_id' => $project->id, 'freelancer_id' => $service->user_id]);
        });
        if ($result instanceof RedirectResponse) {
            return $result;
        }
        $project = $result->project->setRelation('client', $client);
        UserActivity::record('service.ordered', "Ordered “{$project->title}” from {$service->user->full_name} for {$project->budget_label}", $project);
        Notify::serviceOrdered($result->setRelation('freelancer', $service->user));

        return redirect()->route('projects.show', $project)->with('status', "Your order is sent. We will tell you as soon as {$service->user->first_name} answers.");
    }

    /** After a "no", or when the answer takes too long: every freelancer can find the project and send a bid. */
    public function open(Request $request, Project $project): RedirectResponse
    {
        abort_unless($project->user_id === $request->user()->id, 404);
        abort_unless($project->isReserved() && $project->isOpen(), 403, 'This order is no longer waiting for an answer.');
        $title = Str::ucfirst(preg_replace('/^i will (?=.{10})/i', '', $project->title)); // "I will" was the freelancer speaking
        $project->forceFill(['for_freelancer_id' => null, 'title' => $title, 'created_at' => now()])->save(); // new for everyone else
        UserActivity::record('project.opened', "Opened the order “{$title}” to all freelancers", $project);

        return redirect()->route('projects.show', $project)->with('status', 'Your project is open now. All freelancers can find it and send you a bid.');
    }

    private function service(User $client, string $slug): Service
    {
        $service = Service::with(Service::CARD)->where('slug', $slug)->where('status', Service::ACTIVE)->whereHas('user', fn ($q) => $q->visible())->firstOrFail();
        abort_unless((bool) $service->user->freelancerProfile?->isVisibleTo($client), 404);

        return $service;
    }

    private function cannotOrder(User $client, Service $service): ?RedirectResponse
    {
        if ($service->user->freelancerProfile->isAway()) {
            return redirect($service->url)->with('error', "{$service->user->first_name} is not taking orders right now.");
        }
        $waiting = $client->projects()->where('status', Project::OPEN)->where('service_id', $service->id)->whereNotNull('for_freelancer_id')->first();

        return $waiting ? redirect()->route('projects.show', $waiting)->with('status', 'You already ordered this service. Here is your order.') : null;
    }
}
