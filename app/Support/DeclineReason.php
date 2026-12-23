<?php

namespace App\Support;

use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Why a freelancer says no to an offer or an order: <x-decline-modal>. The client reads the answer. */
class DeclineReason
{
    public static function from(Request $request): string
    {
        $data = $request->validateWithBag('decline', [
            'reason_code' => ['required', Rule::in(array_keys(Offer::DECLINE_REASONS))],
            'reason' => ['nullable', 'required_if:reason_code,other', 'string', 'max:250'],
        ], [
            'reason_code.*' => 'Please choose why you are declining, so the client knows.',
            'reason.required_if' => 'Please tell the client your reason.',
            'reason.max' => 'Please keep the reason under 250 characters.',
        ]);
        $details = Str::squish($data['reason'] ?? '');
        $reason = $data['reason_code'] === 'other' ? $details : Offer::DECLINE_REASONS[$data['reason_code']].($details !== '' ? ": {$details}" : '');

        return Str::limit($reason, 297);
    }
}
