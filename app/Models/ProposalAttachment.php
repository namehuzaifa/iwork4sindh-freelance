<?php

namespace App\Models;

use App\Models\Concerns\PrivateFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A work sample sent with a proposal. */
class ProposalAttachment extends Model
{
    use PrivateFile;

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function getUrlAttribute(): string
    {
        return route('proposals.file', $this->id);
    }
}
