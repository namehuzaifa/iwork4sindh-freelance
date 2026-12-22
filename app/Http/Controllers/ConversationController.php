<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Contract;
use App\Models\ContractFile;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Offer;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Messages between a client and a freelancer, one conversation per project: it opens with the client's offer and closes
 * for writing when their contract ends (Conversation::isOpen). The page asks for new messages and the other person's
 * online status every few seconds; with Pusher keys it is told about new messages at once (App\Events\MessageSent).
 */
class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $conversations = $this->conversations($user);

        return $this->page($user, $conversations, $conversations->first(), false);
    }

    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        $conversations = $this->conversations($user);

        return $this->page($user, $conversations, $conversations->firstWhere('id', $id) ?? abort(404), true);
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $conversation = Conversation::of($user)->with(['contract', 'project', 'client.clientProfile', 'freelancer'])->findOrFail($id);
        if (! $conversation->isOpen()) {
            throw ValidationException::withMessages(['body' => $conversation->closedText()]);
        }
        $limits = config('marketplace.limits');
        $validator = Validator::make($request->all(), [
            'body' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'extensions:'.implode(',', ContractFile::EXTENSIONS), 'max:'.($limits['files_mb'] * 1024)],
        ], [
            'body.max' => 'A message can be up to 5,000 characters.',
            'file.extensions' => 'We do not accept this type of file. Use PDF, Word, Excel, PowerPoint, text, image or ZIP files.',
            'file.max' => "A file can be up to {$limits['files_mb']} MB.",
            'file.uploaded' => 'The file could not be uploaded. It may be too large.',
        ]);
        $validator->after(function ($v) use ($request, $conversation) {
            if (blank($request->input('body')) && ! $request->hasFile('file')) {
                $v->errors()->add('body', 'Write a message or attach a file.');
            }
            if ($request->hasFile('file') && ! $conversation->contract) {
                $v->errors()->add('file', 'Files can be shared once a contract has started.');
            } elseif ($request->hasFile('file') && ! $conversation->contract->isActive()) {
                $v->errors()->add('file', 'This contract has ended, so files can no longer be shared.');
            }
        });
        $data = $validator->validate();

        $message = DB::transaction(function () use ($conversation, $user, $data) {
            $message = $conversation->send($user, trim($data['body'] ?? '') ?: null);
            if (isset($data['file'])) {
                ContractFile::store($conversation->contract, $data['file'], $user, ['message_id' => $message->id]);
            }

            return $message;
        });

        try {
            broadcast(new MessageSent($conversation->otherParty($user)->id, $conversation->id));
        } catch (Throwable $e) {
            report($e); // Pusher is down: the other page still finds the message on its next check
        }
        Notify::newMessage($message->setRelation('sender', $user), $conversation);

        return response()->json(['message' => $message->load('file')->toChat($user)]);
    }

    /** New messages since the last one the page has, and the conversation list with its unread counts. */
    public function updates(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $conversation = Conversation::of($user)->with(['contract', 'project', 'client', 'freelancer'])->findOrFail($id);
        $messages = $conversation->messages()->with('file')->where('id', '>', (int) $request->query('after'))->limit(100)->get();
        if ($request->boolean('read', true)) {
            $this->markRead($user, $conversation);
        }

        $open = $conversation->isOpen();

        return response()->json([
            'messages' => $messages->map(fn (Message $m) => $m->toChat($user))->values(),
            'list' => $this->conversations($user)->map(fn (Conversation $c) => $this->item($c, $user))->values(),
            'open' => $open,
            'closed' => $open ? null : $conversation->closedText(),
            'deletes' => ! $open && ! $conversation->purged_at && $conversation->deletesOn(),
            'presence' => $this->presence($conversation->otherParty($user)),
        ]);
    }

    /** On a phone the list and the chat are separate screens, so only an opened chat counts as read here; the page's script marks the first one when it is on screen. */
    private function page(User $user, Collection $conversations, ?Conversation $current, bool $thread): View
    {
        if ($current) {
            if ($thread) {
                $this->markRead($user, $current);
            }
            $messages = $current->messages()->with('file')->reorder('id', 'desc')->limit(200)->get()->reverse()->values();
        }
        $pusher = config('broadcasting.default') === 'pusher' && config('broadcasting.connections.pusher.key')
            ? ['key' => config('broadcasting.connections.pusher.key'), 'cluster' => config('broadcasting.connections.pusher.options.cluster')]
            : null;

        $open = $current?->isOpen() ?? false;

        return view('messages.index', [
            'me' => $user,
            'open' => $open,
            'closedText' => $current && ! $open ? $current->closedText() : null,
            'presence' => $current ? $this->presence($current->otherParty($user)) : null,
            'offer' => $current && ! $current->contract_id
                ? Offer::where('project_id', $current->project_id)->where('freelancer_id', $current->freelancer_id)->latest('id')->first() : null,
            'list' => $conversations->map(fn (Conversation $c) => $this->item($c, $user) + ['other' => $c->otherParty($user)]),
            'current' => $current,
            'other' => $current?->otherParty($user),
            'thread' => $thread,
            'messages' => isset($messages) ? $messages->map(fn (Message $m) => $m->toChat($user)) : collect(),
            'pusher' => $pusher,
        ]);
    }

    /** The person's conversations, newest first. Contracts from before the chat existed get one now. */
    private function conversations(User $user): Collection
    {
        Contract::of($user)->whereDoesntHave('conversation')->get()->each(fn (Contract $contract) => Conversation::forContract($contract));

        return Conversation::of($user)->with(['project', 'contract', 'client.clientProfile', 'freelancer.freelancerProfile', 'latestMessage.file'])
            ->orderByDesc('last_message_at')->orderByDesc('id')->get();
    }

    private function item(Conversation $conversation, User $user): array
    {
        $other = $conversation->otherParty($user);
        $last = $conversation->latestMessage;

        return [
            'id' => $conversation->id,
            'url' => route('messages.show', $conversation->id),
            'name' => $other->display_name,
            'project' => $conversation->project->title,
            'snippet' => $last ? ($last->body ?? ($last->file ? '📎 '.$last->file->name : '')) : '',
            'time' => $last ? ($last->created_at->isToday() ? $last->created_at->format('g:i A') : $last->created_at->format('j M')) : '',
            'unread' => $conversation->unreadFor($user),
            'online' => $other->isOnline(),
        ];
    }

    /** @return array{online: bool, label: string} */
    private function presence(User $other): array
    {
        return ['online' => $other->isOnline(), 'label' => $other->presenceLabel()];
    }

    private function markRead(User $user, Conversation $conversation): void
    {
        $conversation->markRead($user);
        $user->unreadNotifications()->where('data->key', "conversation:{$conversation->id}")->update(['read_at' => now()]);
    }
}
