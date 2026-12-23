<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One chat message. Without a sender it is a note from the site. */
class Message extends Model
{
    protected $fillable = ['body'];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function file(): HasOne
    {
        return $this->hasOne(ContractFile::class);
    }

    public function isNote(): bool
    {
        return $this->user_id === null;
    }

    /** What the chat page shows. Built here so the first page and later updates look the same. */
    public function toChat(User $viewer): array
    {
        $day = $this->created_at;

        return [
            'id' => $this->id,
            'kind' => $this->isNote() ? 'note' : ($this->user_id === $viewer->id ? 'me' : 'them'),
            'body' => $this->body,
            'time' => $day->format('g:i A'),
            'day' => $day->isToday() ? 'Today' : ($day->isYesterday() ? 'Yesterday' : $day->format('j M Y')),
            'file' => $this->file ? ['name' => $this->file->name, 'size' => $this->file->size_label, 'icon' => $this->file->icon, 'url' => $this->file->url, 'view' => $this->file->view_url] : null,
        ];
    }
}
