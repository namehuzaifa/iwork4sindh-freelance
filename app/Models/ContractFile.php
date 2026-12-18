<?php

namespace App\Models;

use App\Models\Concerns\PrivateFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;

/** A file shared on a contract: in the Files tab, with submitted work or in the chat. Only the two sides can download it. */
class ContractFile extends Model
{
    use PrivateFile;

    public const FOLDER = 'contract-files';

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    /** @param  array  $links  milestone_id or message_id */
    public static function store(Contract $contract, UploadedFile $file, User $by, array $links = []): self
    {
        $row = $contract->files()->make(static::fromUpload($file, self::FOLDER));
        $row->forceFill(['user_id' => $by->id] + $links)->save();

        return $row;
    }

    public function getUrlAttribute(): string
    {
        return route('contracts.file', $this->id);
    }

    /** "Shared by Ali Khan with Design and product pages" */
    public function getOriginLabelAttribute(): string
    {
        return collect([
            'Shared by '.($this->uploader?->display_name ?? 'a former member'),
            $this->milestone ? "with “{$this->milestone->title}”" : null,
            $this->message_id ? 'in the chat' : null,
        ])->filter()->implode(' ');
    }
}
