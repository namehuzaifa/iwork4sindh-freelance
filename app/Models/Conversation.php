<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * The chat between the client and the freelancer of a project. It opens when the freelancer accepts an offer.
 * Each side remembers the last message it has seen; later messages from the other side are unread.
 */
class Conversation extends Model
{
    protected $fillable = ['project_id', 'client_id', 'freelancer_id', 'contract_id'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime', 'client_read_id' => 'integer', 'freelancer_read_id' => 'integer'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /** Conversations where the person is the client or the freelancer. */
    public function scopeOf(Builder $query, User $user): void
    {
        $query->where($user->isClient() ? 'client_id' : 'freelancer_id', $user->id);
    }

    /** The chat of a contract, opened with a note the first time. */
    public static function forContract(Contract $contract): self
    {
        $conversation = static::firstOrCreate(
            ['project_id' => $contract->project_id, 'freelancer_id' => $contract->freelancer_id],
            ['client_id' => $contract->client_id, 'contract_id' => $contract->id],
        );
        if ($conversation->wasRecentlyCreated) {
            $conversation->note('The freelancer accepted the client’s offer. You can now discuss this project here.');
        }

        return $conversation;
    }

    public function otherParty(User $user): User
    {
        return $user->id === $this->client_id ? $this->freelancer : $this->client;
    }

    public function isParty(User $user): bool
    {
        return in_array($user->id, [$this->client_id, $this->freelancer_id], true);
    }

    /** A message from a person. The sender has seen their own message. */
    public function send(User $from, ?string $body): Message
    {
        $message = $this->messages()->make(['body' => $body]);
        $message->user_id = $from->id;
        $message->save();
        $this->forceFill(['last_message_at' => $message->created_at, $this->readColumn($from) => $message->id])->save();

        return $message;
    }

    /** A line from the site, e.g. "Milestone 2 was submitted for review". */
    public function note(string $text): Message
    {
        $message = $this->messages()->create(['body' => $text]);
        $this->forceFill(['last_message_at' => $message->created_at])->save();

        return $message;
    }

    public function unreadFor(User $user): int
    {
        return $this->messages()->where('user_id', $this->otherPartyId($user))->where('id', '>', $this->{$this->readColumn($user)})->count();
    }

    public function markRead(User $user): void
    {
        $column = $this->readColumn($user);
        $last = (int) $this->messages()->max('id');
        if ($last > $this->{$column}) {
            // A query, so updated_at does not change and a slower request cannot move the mark back
            static::whereKey($this->id)->where($column, '<', $last)->update([$column => $last]);
            $this->{$column} = $last;
        }
    }

    /** Unread messages in all of the person's conversations, for the header. */
    public static function unreadTotal(User $user): int
    {
        [$mine, $other, $read] = $user->isClient()
            ? ['client_id', 'freelancer_id', 'client_read_id']
            : ['freelancer_id', 'client_id', 'freelancer_read_id'];

        return Message::join('conversations', 'conversations.id', '=', 'messages.conversation_id')
            ->where("conversations.{$mine}", $user->id)
            ->whereColumn('messages.user_id', "conversations.{$other}")
            ->whereColumn('messages.id', '>', "conversations.{$read}")
            ->count(DB::raw('messages.id'));
    }

    private function readColumn(User $user): string
    {
        return $user->id === $this->client_id ? 'client_read_id' : 'freelancer_read_id';
    }

    private function otherPartyId(User $user): int
    {
        return $user->id === $this->client_id ? $this->freelancer_id : $this->client_id;
    }
}
