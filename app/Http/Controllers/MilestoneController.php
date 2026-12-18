<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractFile;
use App\Models\Milestone;
use App\Support\FileRules;
use App\Support\Notify;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** The freelancer submits the work of a milestone; the client approves it or asks for changes. */
class MilestoneController extends Controller
{
    public function submit(Request $request, int $id, int $milestone): RedirectResponse
    {
        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'note' => ['required', 'string', 'min:10', 'max:3000'],
            ...FileRules::rules(),
        ], [
            'note.required' => 'Please tell the client what you completed and how to review it.',
            'note.min' => 'Please write at least 10 characters for the client.',
            ...FileRules::messages(),
        ]);
        $validator->after(fn ($v) => FileRules::check($v, (array) $request->file('files', [])));
        $data = $validator->validateWithBag('submit');

        $result = $this->change($request, $id, $milestone, function (Contract $contract, Milestone $m) use ($user, $data) {
            if (! $m->isOpenForWork()) {
                return 'This milestone cannot be submitted now.';
            }
            $m->forceFill(['status' => Milestone::SUBMITTED, 'submission_note' => trim($data['note']), 'change_note' => null, 'submitted_at' => now()])->save();
            foreach ($data['files'] ?? [] as $file) {
                ContractFile::store($contract, $file, $user, ['milestone_id' => $m->id]);
            }
            $contract->record('submitted', $user, ['title' => $m->title]);

            return null;
        });
        if (is_string($result)) {
            return back()->with('error', $result);
        }
        [$contract, $m] = $result;
        $contract->conversation?->note("“{$m->title}” was submitted for review.");
        Notify::milestoneSubmitted($m);

        return redirect()->route('contracts.show', $contract->id)->with('status', "Your work was sent to {$contract->client->display_name} for review.");
    }

    public function approve(Request $request, int $id, int $milestone): RedirectResponse
    {
        $user = $request->user();
        $result = $this->change($request, $id, $milestone, function (Contract $contract, Milestone $m) use ($user) {
            if ($m->status !== Milestone::SUBMITTED) {
                return 'Only submitted work can be approved.';
            }
            $m->forceFill(['status' => Milestone::APPROVED, 'approved_at' => now()])->save();
            $contract->milestones()->where('status', Milestone::PENDING)->where('position', '>', $m->position)
                ->orderBy('position')->first()?->forceFill(['status' => Milestone::ACTIVE])->save();
            $contract->record('approved', $user, ['title' => $m->title]);

            return null;
        });
        if (is_string($result)) {
            return back()->with('error', $result);
        }
        [$contract, $m] = $result;
        $contract->conversation?->note("“{$m->title}” was approved.");
        Notify::milestoneApproved($m);
        $allDone = $contract->milestones()->where('status', '!=', Milestone::APPROVED)->doesntExist();

        return redirect()->route('contracts.show', $contract->id)->with('status', $allDone
            ? 'Milestone approved. All the work is done: you can now end the contract and leave feedback for '.$contract->freelancer->full_name.' in one step.'
            : 'Milestone approved. The next milestone has started.');
    }

    public function changes(Request $request, int $id, int $milestone): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validateWithBag('changes', ['note' => ['required', 'string', 'min:5', 'max:2000']], [
            'note.*' => 'Please tell the freelancer what needs to change.',
        ]);
        $result = $this->change($request, $id, $milestone, function (Contract $contract, Milestone $m) use ($user, $data) {
            if ($m->status !== Milestone::SUBMITTED) {
                return 'You can ask for changes to submitted work only.';
            }
            $m->forceFill(['status' => Milestone::CHANGES, 'change_note' => trim($data['note'])])->save();
            $contract->record('changes', $user, ['title' => $m->title]);

            return null;
        });
        if (is_string($result)) {
            return back()->with('error', $result);
        }
        [$contract, $m] = $result;
        $contract->conversation?->note("Changes were requested for “{$m->title}”.");
        Notify::changesRequested($m);

        return redirect()->route('contracts.show', $contract->id)->with('status', "{$contract->freelancer->full_name} was asked to make the changes.");
    }

    /**
     * Runs $apply with the contract and milestone locked, so two clicks or both sides at once cannot mix up the status.
     *
     * @param  Closure(Contract, Milestone): ?string  $apply  returns an error message, or null when done
     * @return string|array{0: Contract, 1: Milestone}
     */
    private function change(Request $request, int $id, int $milestoneId, Closure $apply): string|array
    {
        return DB::transaction(function () use ($request, $id, $milestoneId, $apply) {
            $contract = Contract::of($request->user())->lockForUpdate()->findOrFail($id);
            $milestone = $contract->milestones()->lockForUpdate()->findOrFail($milestoneId);
            if (! $contract->isActive()) {
                return 'This contract has ended.';
            }
            $error = $apply($contract, $milestone->setRelation('contract', $contract));

            return $error ?? [$contract->load(['client.clientProfile', 'freelancer', 'conversation']), $milestone];
        });
    }
}
