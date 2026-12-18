<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Contract;
use App\Models\ContractFile;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Module 9: messages between a client and a freelancer. */
class MessageTest extends TestCase
{
    public function test_the_client_and_the_freelancer_chat(): void
    {
        Event::fake([MessageSent::class]);
        $contract = WorkspaceTest::contract();
        [$client, $freelancer] = [$contract->client, $contract->freelancer];
        $chat = Conversation::sole();
        $this->assertSame([$contract->id, $client->id, $freelancer->id], [$chat->contract_id, $chat->client_id, $chat->freelancer_id]);

        $this->browser($client)->get('/messages')->assertOk()->assertSee($freelancer->full_name)->assertSee('You can now discuss this project here.');
        $this->postJson("/messages/{$chat->id}", ['body' => '  '])->assertStatus(422)->assertJsonPath('errors.body.0', 'Write a message or attach a file.');
        $this->postJson("/messages/{$chat->id}", ['body' => 'Assalam o Alaikum! When can you start?'])
            ->assertOk()->assertJsonPath('message.kind', 'me')->assertJsonPath('message.body', 'Assalam o Alaikum! When can you start?');
        $this->postJson("/messages/{$chat->id}", ['body' => 'The logo files are ready too.'])->assertOk();
        Event::assertDispatched(MessageSent::class, fn (MessageSent $e) => $e->recipientId === $freelancer->id && $e->conversationId === $chat->id);
        $this->assertSame(1, $freelancer->notifications()->count(), 'One notice while the chat is unread, not one per message');

        // The freelancer sees two unread messages until opening the chat
        $this->assertSame(2, $freelancer->fresh()->unreadMessageCount());
        $this->browser($freelancer)->get('/dashboard')->assertSee('Messages')->assertSee('(2 unread)');
        $this->getJson("/messages/{$chat->id}/updates?after=0&read=0")->assertOk()->assertJsonCount(3, 'messages')->assertJsonPath('list.0.unread', 2);
        $this->assertSame(2, Conversation::unreadTotal($freelancer), 'read=0: the list screen on a phone does not count as read');
        $updates = $this->getJson("/messages/{$chat->id}/updates?after=0")->assertJsonPath('messages.1.kind', 'them')->assertJsonPath('list.0.unread', 0);
        $this->assertSame(0, Conversation::unreadTotal($freelancer));
        $this->assertNotNull($freelancer->notifications()->first()->read_at, 'Opening the chat also clears its notice');
        $this->assertStringNotContainsString($client->email, $updates->getContent());

        // Only new messages come with ?after=
        $last = $updates->json('messages.2.id');
        $this->postJson("/messages/{$chat->id}", ['body' => 'I can start on Monday.'])->assertJsonPath('message.kind', 'me');
        $this->getJson("/messages/{$chat->id}/updates?after={$last}")->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.body', 'I can start on Monday.');
        $this->browser($client)->get("/messages/{$chat->id}")->assertOk()
            ->assertSeeInOrder(['You can now discuss this project here.', 'When can you start?', 'The logo files are ready too.', 'I can start on Monday.'], false);
        $this->assertSame(0, Conversation::unreadTotal($client), 'Opening a chat marks it read');
    }

    public function test_files_can_be_sent_in_the_chat(): void
    {
        Storage::fake('local');
        $contract = WorkspaceTest::contract();
        $chat = Conversation::sole();

        $this->browser($contract->freelancer)->postJson("/messages/{$chat->id}", ['file' => UploadedFile::fake()->create('mockup.png', 300, 'image/png')])
            ->assertOk()->assertJsonPath('message.file.name', 'mockup.png');
        $file = ContractFile::sole();
        $this->assertNotNull($file->message_id);
        $this->get("/workspace/{$contract->id}?tab=files")->assertSee('mockup.png');
        $this->postJson("/messages/{$chat->id}", ['file' => UploadedFile::fake()->create('setup.exe', 10)])->assertStatus(422);
        $this->browser($contract->client)->get($file->url)->assertOk();

        // Once the contract ends the chat stays open for words, not for files
        $contract->forceFill(['status' => Contract::COMPLETED, 'ended_at' => now()])->save();
        $this->browser($contract->freelancer)->get("/messages/{$chat->id}")->assertOk()->assertDontSee('Attach a file');
        $this->postJson("/messages/{$chat->id}", ['file' => UploadedFile::fake()->create('late.png', 10, 'image/png')])
            ->assertStatus(422)->assertJsonPath('errors.file.0', 'This contract has ended, so files can no longer be shared.');
        $this->postJson("/messages/{$chat->id}", ['body' => 'Thank you for the work!'])->assertOk();
        $this->assertSame(1, ContractFile::count());
    }

    public function test_chats_are_private(): void
    {
        $contract = WorkspaceTest::contract();
        $chat = Conversation::sole();
        $stranger = User::factory()->ready()->create();

        $this->browser($stranger)->get('/messages')->assertOk()->assertSee('No conversations yet')->assertDontSee($contract->title);
        $this->get("/messages/{$chat->id}")->assertNotFound();
        $this->postJson("/messages/{$chat->id}", ['body' => 'Hello'])->assertNotFound();
        $this->getJson("/messages/{$chat->id}/updates")->assertNotFound();
        $this->browser()->get('/messages')->assertRedirect('/login');

        // Contact details never reach the page
        $page = $this->browser($contract->client)->get('/messages')->assertOk();
        $page->assertDontSee($contract->freelancer->email)->assertDontSee((string) $contract->freelancer->phone);
    }
}
