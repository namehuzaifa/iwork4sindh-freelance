<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The chat between the client and a freelancer about a project. It opens when the client sends the freelancer an offer,
 * stays open while they are deciding (the project is open and the proposal active) and while their contract runs,
 * and closes for writing when the contract ends: both can still read it until its messages and the files shared in it are
 * deleted, config('marketplace.chat_keep_days') days later (purge()). A new contract on another project opens a new chat.
 * Each side remembers the last message it has seen; later messages from the other side are unread.
 */
class Conversation extends Model
{
    protected $fillable = ['project_id', 'client_id', 'freelancer_id', 'contract_id'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime', 'purged_at' => 'datetime', 'client_read_id' => 'integer', 'freelancer_read_id' => 'integer'];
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

    /** The chat of a contract, opened with a note the first time. The chat of the offer becomes the contract's. */
    public static function forContract(Contract $contract): self
    {
        $conversation = static::firstOrCreate(
            ['project_id' => $contract->project_id, 'freelancer_id' => $contract->freelancer_id],
            ['client_id' => $contract->client_id, 'contract_id' => $contract->id],
        );
        if ($conversation->wasRecentlyCreated) {
            $conversation->note('The freelancer accepted the client’s offer. You can now discuss this project here.');
        } elseif ($conversation->contract_id !== $contract->id) {
            $conversation->forceFill(['contract_id' => $contract->id])->save();
            $conversation->note('The freelancer accepted the offer. The contract has started.');
        }

        return $conversation->setRelation('contract', $contract);
    }

    /** The chat about an offer: opened when the client sends it, so both can talk about the terms. */
    public static function forOffer(Offer $offer, User $client): self
    {
        $conversation = static::firstOrCreate(
            ['project_id' => $offer->project_id, 'freelancer_id' => $offer->freelancer_id],
            ['client_id' => $client->id],
        );
        $conversation->note($conversation->wasRecentlyCreated
            ? "{$client->display_name} sent an offer: “{$offer->title}”. You can talk about it here."
            : "{$client->display_name} sent a new offer: “{$offer->title}”.");

        return $conversation;
    }

    /** Messages can be sent: the contract runs, or there is no contract yet and the freelancer is still being considered. */
    public function isOpen(): bool
    {
        if ($this->contract_id) {
            return (bool) $this->contract?->isActive();
        }

        return $this->project?->isOpen()
            && Proposal::where('project_id', $this->project_id)->where('user_id', $this->freelancer_id)->where('status', Proposal::ACTIVE)->exists();
    }

    /** When the messages of an ended contract's chat will be deleted; null while it runs or when there is no contract. */
    public function deletesOn(): ?Carbon
    {
        $contract = $this->contract;

        return $contract && ! $contract->isActive() && $contract->ended_at
            ? $contract->ended_at->copy()->addDays((int) config('marketplace.chat_keep_days'))
            : null;
    }

    /** Why nobody can write here any more, and when the messages go: for the place where the message box was. */
    public function closedText(): string
    {
        $contract = $this->contract;
        if (! $contract) {
            return 'This project is no longer open for this freelancer, so the chat is closed. You can still read it.';
        }
        $ended = ($contract->status === Contract::CANCELLED ? 'The iWork4Sindh team cancelled this contract' : 'This contract ended')
            .' on '.$contract->ended_at?->format('j M Y').', so the chat is closed.';
        if ($this->purged_at) {
            return "{$ended} Its messages and files were deleted on {$this->purged_at->format('j M Y')}.";
        }
        $on = $this->deletesOn();

        return $on ? "{$ended} Its messages and the files shared in it will be deleted on {$on->format('j M Y')}. Save anything you need before then." : $ended;
    }

    /** Deletes the messages and the files shared in the chat, and leaves a note saying so. The conversation stays. */
    public function purge(): void
    {
        DB::transaction(function () {
            ContractFile::whereIn('message_id', $this->messages()->select('id'))->get()->each->delete(); // deletes the stored files too
            $this->messages()->delete();
            $this->forceFill(['purged_at' => now(), 'client_read_id' => 0, 'freelancer_read_id' => 0])->save();
            $this->note('The messages and files of this chat were deleted '.config('marketplace.chat_keep_days').' days after the contract ended.');
        });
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
