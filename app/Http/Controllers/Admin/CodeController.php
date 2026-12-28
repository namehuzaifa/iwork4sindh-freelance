<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Support\CustomCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Website > Custom code. What is entered here runs in the browser of every visitor, so only super admins can change it,
 * each time with their password: an unlocked computer is not enough.
 */
class CodeController extends Controller
{
    public function edit(Request $request): View
    {
        $previous = site('code_previous');
        $showsPrevious = $previous && $request->boolean('previous');

        return view('admin.settings.code', [
            'code' => $showsPrevious ? $previous : CustomCode::current(),
            'on' => site('code_on') !== false,
            'showsPrevious' => $showsPrevious,
            'previousAt' => $previous ? Carbon::parse($previous['at'])->timezone(config('app.timezone')) : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'code_css' => ['nullable', 'string', 'max:200000', 'not_regex:#</?style#i'],
            'code_js' => ['nullable', 'string', 'max:200000', 'not_regex:#</?script#i'],
            'code_head' => ['nullable', 'string', 'max:50000'],
            'code_body' => ['nullable', 'string', 'max:50000'],
            'password' => ['required', 'current_password:admin'],
        ], [
            'code_css.not_regex' => 'Please leave out <style> and </style>: this field takes only the CSS itself.',
            'code_js.not_regex' => 'Please leave out <script> and </script>: this field takes only the JavaScript itself. A complete <script> tag goes in “HTML before </body>”.',
            'password.required' => 'Please enter your password.',
            'password.current_password' => 'Your password is not correct.',
        ]);
        $code = collect(CustomCode::FIELDS)->mapWithKeys(fn ($field) => [$field => trim(str_replace("\r\n", "\n", (string) $request->input($field)))])->all();
        $before = CustomCode::current();
        $changed = array_keys(array_diff_assoc($code, $before));
        $on = $request->boolean('code_on');
        if (! $changed && $on === (site('code_on') !== false)) {
            return redirect()->route('admin.code')->with('status', 'Nothing was changed.');
        }
        CustomCode::save($code, $on);
        $names = ['code_css' => 'CSS', 'code_js' => 'JavaScript', 'code_head' => 'HTML in <head>', 'code_body' => 'HTML before </body>'];
        AdminActivity::record('code.updated', ($changed ? 'Changed custom code: '.implode(', ', array_map(fn ($field) => $names[$field], $changed)) : 'Custom code').($on ? '' : ' (switched off)'));

        return redirect()->route('admin.code')->with('status', $on ? 'Saved. Please open the website and check that everything still works.' : 'Saved. Custom code is switched off.');
    }
}
