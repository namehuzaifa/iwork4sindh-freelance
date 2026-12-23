<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractFile;
use App\Support\FileRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The Files tab of a workspace: both sides share files; only they (and admins) can open them. */
class ContractFileController extends Controller
{
    public function store(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $contract = Contract::of($user)->findOrFail($id);
        if (! $contract->isActive()) {
            return back()->with('error', 'This contract has ended. Files can no longer be added.');
        }
        $validator = Validator::make($request->all(), ['files' => ['required', ...FileRules::rules()['files']], 'files.*' => FileRules::rules()['files.*']],
            ['files.required' => 'Please choose at least one file.', ...FileRules::messages()]);
        $validator->after(fn ($v) => FileRules::check($v, (array) $request->file('files', [])));
        $files = $validator->validateWithBag('files')['files'];

        foreach ($files as $file) {
            ContractFile::store($contract, $file, $user);
        }
        $contract->record('files', $user, ['count' => count($files)]);
        $count = count($files) === 1 ? 'The file was' : count($files).' files were';

        return redirect()->route('contracts.show', ['id' => $contract->id, 'tab' => 'files'])->with('status', "{$count} shared. {$contract->otherParty($user)->display_name} can now open ".(count($files) === 1 ? 'it.' : 'them.'));
    }

    public function download(Request $request, int $id): StreamedResponse
    {
        $file = ContractFile::with('contract')->findOrFail($id);
        $user = $request->user();
        $allowed = (bool) Auth::guard('admin')->user()?->is_active
            || ($user && in_array($user->id, [$file->contract->client_id, $file->contract->freelancer_id], true));
        abort_unless($allowed, 404);

        return $file->download($request->boolean('view'));
    }
}
