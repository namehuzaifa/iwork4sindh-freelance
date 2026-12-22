<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\ContractReport;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Problems clients and freelancers report on their contracts, with proof. The team looks into each and answers the reporter. */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = array_key_exists((string) $request->query('status'), ContractReport::STATUSES) ? $request->query('status') : null;
        $userId = (int) $request->query('user');

        return view('admin.reports.index', [
            'status' => $status,
            'counts' => ContractReport::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'reports' => ContractReport::with(['contract', 'reporter.clientProfile', 'reported.clientProfile'])->withCount('files')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($userId, fn ($q) => $q->where(fn ($w) => $w->where('user_id', $userId)->orWhere('reported_user_id', $userId)))
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $person = fn ($user) => $user->whereAny(['email', 'first_name', 'last_name'], 'like', $like)
                        ->orWhereHas('clientProfile', fn ($p) => $p->where('display_name', 'like', $like));
                    $query->where(fn ($q) => $q->whereHas('contract', fn ($c) => $c->where('title', 'like', $like))
                        ->orWhereHas('reporter', $person)->orWhereHas('reported', $person));
                })
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function show(ContractReport $report): View
    {
        $report->load(['contract.conversation', 'reporter.clientProfile', 'reported.clientProfile', 'files', 'handler']);

        return view('admin.reports.show', [
            'report' => $report,
            'otherReports' => ContractReport::with(['contract', 'reporter.clientProfile'])->whereKeyNot($report->id)
                ->where(fn ($q) => $q->where('contract_id', $report->contract_id)->orWhere('reported_user_id', $report->reported_user_id))
                ->latest('id')->limit(10)->get(),
            'history' => AdminActivity::with('admin')->whereMorphedTo('subject', $report)->latest('id')->limit(20)->get(),
        ]);
    }

    /** "Under review" tells the reporter someone is on it; "Resolved" needs the answer the reporter will read. */
    public function update(Request $request, ContractReport $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:reviewing,resolved'],
            'admin_note' => ['required_if:status,resolved', 'nullable', 'string', 'min:10', 'max:2000'],
        ], [
            'admin_note.required_if' => 'Write the answer the person who reported will read.',
            'admin_note.min' => 'The answer needs at least 10 characters.',
        ]);
        $resolved = $data['status'] === ContractReport::RESOLVED;
        $report->forceFill([
            'status' => $data['status'],
            'admin_note' => $resolved ? trim($data['admin_note']) : $report->admin_note,
            'handled_by' => $request->user('admin')->id,
            'handled_at' => $resolved ? now() : null,
        ])->save();

        $report->load(['contract', 'reporter']);
        AdminActivity::record($resolved ? 'report.resolved' : 'report.reviewing', ($resolved
            ? "Resolved report #{$report->id} on “{$report->contract->title}”. Answer: ".Str::limit($report->admin_note, 200)
            : "Started reviewing report #{$report->id} on “{$report->contract->title}”"), $report);
        if ($resolved) {
            Notify::reportResolved($report);
        }

        return back()->with('status', $resolved ? "The report is resolved. {$report->reporter->display_name} was sent your answer." : 'The report is marked as under review.');
    }
}
