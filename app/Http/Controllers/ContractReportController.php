<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractReport;
use App\Models\ContractReportFile;
use App\Models\UserActivity;
use App\Rules\TextLength;
use App\Support\FileRules;
use App\Support\Notify;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "Report a problem" in the workspace: the client or the freelancer tells the iWork4Sindh team, with proof. */
class ContractReportController extends Controller
{
    public function store(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $contract = Contract::of($user)->with(['client.clientProfile', 'freelancer'])->findOrFail($id);
        if (! $contract->canBeReported()) {
            return back()->with('error', 'This contract ended more than '.config('marketplace.report_days').' days ago. Please contact support instead.');
        }
        if ($contract->reports()->where('user_id', $user->id)->where('status', '!=', ContractReport::RESOLVED)->exists()) {
            return back()->with('error', 'You already have a report on this contract that our team is looking into.');
        }

        RichText::prepare($request, ['details']);
        $limits = config('marketplace.limits');
        $validator = Validator::make($request->all(), [
            'reason' => ['required', Rule::in(array_keys(ContractReport::reasonsFor($user)))],
            'details' => ['required', 'string', new TextLength(30, 3000, 'Please describe what happened in at least 30 characters.')],
            'files' => ['required', ...FileRules::rules()['files']],
            'files.*' => FileRules::rules()['files.*'],
        ], [
            'reason.*' => 'Please choose what the problem is.',
            'details.required' => 'Please describe what happened.',
            'files.required' => 'Please attach proof, for example a screenshot of the chat. If they stopped answering, a screenshot of your unanswered messages is enough.',
            ...FileRules::messages(),
        ]);
        $validator->after(fn ($v) => FileRules::check($v, (array) $request->file('files', [])));
        $data = $validator->validateWithBag('report');

        $report = DB::transaction(function () use ($contract, $user, $data) {
            $report = $contract->reports()->make(['reason' => $data['reason'], 'details' => $data['details']]);
            $report->forceFill(['user_id' => $user->id, 'reported_user_id' => $contract->otherParty($user)->id])->save();
            foreach ($data['files'] as $file) {
                $report->files()->create(ContractReportFile::fromUpload($file, ContractReportFile::FOLDER));
            }

            return $report;
        });
        UserActivity::record('report.sent', "Reported {$contract->otherParty($user)->display_name} on “{$contract->title}”: {$report->reason_label}", $report);
        Notify::reportReceived($report->setRelation('contract', $contract)->setRelation('reporter', $user)->setRelation('reported', $contract->otherParty($user)));

        return redirect()->route('contracts.show', $contract->id)
            ->with('status', 'Your report was sent to the '.site('name').' team. We will look into it and answer you here and by email. '.$contract->otherParty($user)->display_name.' is not told about your report.');
    }

    /** Proof is for the person who sent it and for admins, never for the person reported. */
    public function download(Request $request, int $id): StreamedResponse
    {
        $file = ContractReportFile::with('report')->findOrFail($id);
        $allowed = (bool) Auth::guard('admin')->user()?->is_active || $request->user()?->id === $file->report->user_id;
        abort_unless($allowed, 404);

        return $file->download($request->boolean('view'));
    }
}
