<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminActivity;
use App\Models\Contract;
use App\Models\Message;
use App\Models\Review;
use Tests\TestCase;

/** Module 11: contracts and reviews in the admin panel. */
class AdminModerationTest extends TestCase
{
    private function admin(string $role = 'super_admin'): Admin
    {
        return Admin::create(['name' => ucfirst($role), 'email' => "{$role}@example.com", 'password' => 'admin-pass-1', 'role' => $role]);
    }

    public function test_admins_see_contracts_and_only_super_admins_read_chats(): void
    {
        $contract = WorkspaceTest::contract();
        $this->browser($contract->client)->postJson("/messages/{$contract->conversation->id}", ['body' => 'Private words between us.'])->assertOk();

        $this->browser()->get('/admin/contracts')->assertRedirect('/admin/login');
        $this->browser($contract->client)->get("/admin/contracts/{$contract->id}")->assertRedirect('/admin/login');

        $this->browser()->actingAs($this->admin('moderator'), 'admin');
        $this->get('/admin')->assertOk()->assertSee('Contracts in progress');
        $this->get('/admin/contracts')->assertOk()->assertSee('Shop website')->assertSee($contract->freelancer->full_name);
        $this->get('/admin/contracts?status=completed')->assertDontSee('Shop website');
        $this->get('/admin/contracts?user='.$contract->freelancer_id)->assertSee('Shop website');
        $this->get("/admin/contracts/{$contract->id}")->assertOk()->assertSee('Build and launch')->assertDontSee('Read messages');
        $this->get("/admin/contracts/{$contract->id}/messages")->assertForbidden();

        $super = $this->admin();
        $this->browser()->actingAs($super, 'admin');
        $this->get("/admin/contracts/{$contract->id}")->assertSee('Read messages (1)');
        $this->get("/admin/contracts/{$contract->id}/messages")->assertOk()->assertSee('Private words between us.');
        $this->assertSame('contract.messages_viewed', AdminActivity::latest('id')->value('action'), 'Reading a chat is logged');
        $this->get("/admin/users/{$contract->freelancer_id}")->assertOk()->assertSee('Working on now')->assertSee('Shop website')->assertViewHas('numbers', fn (array $numbers) => $numbers['contracts']->all() === ['active' => 1]);
    }

    public function test_an_admin_cancels_a_contract(): void
    {
        $contract = WorkspaceTest::contract();
        [$client, $freelancer] = [$contract->client, $contract->freelancer];
        $this->browser()->actingAs($this->admin('moderator'), 'admin');

        $this->post("/admin/contracts/{$contract->id}/cancel", ['reason' => 'no'])->assertSessionHasErrors('reason');
        $this->post("/admin/contracts/{$contract->id}/cancel", ['reason' => 'Both sides asked support to stop the work.'])->assertSessionHas('status');
        $contract->refresh();
        $this->assertSame(['cancelled', 'Both sides asked support to stop the work.', null], [$contract->status, $contract->cancel_reason, $contract->ended_by]);
        $this->post("/admin/contracts/{$contract->id}/cancel", ['reason' => 'Trying a second time.'])->assertSessionHas('error');
        $this->assertSame(1, $client->notifications()->count());
        $this->assertSame(1, $freelancer->notifications()->count());
        $this->assertTrue(Message::where('body', 'like', 'The iWork4Sindh team cancelled this contract.%')->exists(), 'A note in the chat');

        // Both sides see why; no more work, but feedback is still possible
        $this->browser($freelancer)->get("/workspace/{$contract->id}")->assertSee('The iWork4Sindh team cancelled this contract')->assertSee('Both sides asked support to stop the work.')
            ->assertSee('Not finished')->assertDontSee('Submit work');
        $milestone = $contract->milestones->first();
        $this->post("/workspace/{$contract->id}/milestones/{$milestone->id}/submit", ['note' => 'Sending it anyway here.'])->assertSessionHas('error', 'This contract has ended.');
        $this->post("/workspace/{$contract->id}/review", ['rating' => 3, 'comment' => 'It did not work out.'])->assertSessionHas('status');
    }

    public function test_an_admin_hides_a_review(): void
    {
        $contract = WorkspaceTest::contract();
        [$client, $freelancer] = [$contract->client, $contract->freelancer];
        $this->browser($client)->post("/workspace/{$contract->id}/end", ['rating' => 1, 'comment' => 'Call me on 0300 1234567 instead.']);
        $review = Review::sole();
        $this->assertSame([1.0, 1], $freelancer->fresh()->ratingSummary());

        $this->browser()->actingAs($this->admin('moderator'), 'admin');
        $this->get('/admin')->assertSee('1–2 star reviews in 30 days');
        $this->get('/admin/reviews?rating=low')->assertOk()->assertSee('Call me on 0300 1234567 instead.');
        $this->get('/admin/reviews?rating=5')->assertDontSee('Call me on');
        $this->post("/admin/reviews/{$review->id}/hide", ['reason' => 'x'])->assertSessionHasErrors('reason');
        $this->post("/admin/reviews/{$review->id}/hide", ['reason' => 'Reviews cannot share phone numbers.'])->assertSessionHas('status');
        $this->assertTrue($review->fresh()->isHidden());
        $this->get('/admin/reviews?state=hidden')->assertSee('Reviews cannot share phone numbers.');
        $this->assertTrue($client->notifications()->where('data->text', 'like', '%was hidden from profiles%')->exists(), 'The reviewer is told why');

        // Gone from the profile and the rating; the workspace says so
        $this->browser()->get($freelancer->profile_url)->assertDontSee('Call me on')->assertDontSee('What clients say')->assertSee('Job completed');
        $this->assertSame([0.0, 0], $freelancer->fresh()->ratingSummary());
        $this->browser($client)->get("/workspace/{$contract->id}")->assertSee('Hidden from profiles by the iWork4Sindh team');

        $this->browser()->actingAs(Admin::where('role', 'moderator')->sole(), 'admin');
        $this->post("/admin/reviews/{$review->id}/restore")->assertSessionHas('status');
        $this->assertFalse($review->fresh()->isHidden());
        $this->assertSame(['review.hidden', 'review.restored'], AdminActivity::orderBy('id')->pluck('action')->all());
        $this->assertSame(Contract::COMPLETED, $contract->fresh()->status);
    }
}
