<?php

namespace App\Models;

use App\Models\Concerns\PrivateFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Proof sent with a report. Only the person who reported and admins can download it. */
class ContractReportFile extends Model
{
    use PrivateFile;

    public const FOLDER = 'report-files';

    public function report(): BelongsTo
    {
        return $this->belongsTo(ContractReport::class, 'contract_report_id');
    }

    public function getUrlAttribute(): string
    {
        return route('reports.file', $this->id);
    }
}
