<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Contract;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Tests\TestCase;

/** Module 7: offers and contracts. */
class OfferTest extends TestCase
{
    private function form(array $changes = []): array
    {
        return $changes + [
            'title' => 'Shop website', 'budget_type' => 'fixed', 'currency' => 'PKR', 'amount' => '50000',
            'start_date' => today()->toDateString(), 'end_date' => today()->addMonth()->toDateString(),
            'scope' => 'Build the shop with 20 products and a checkout page.', 'message' => 'Welcome aboard', 'agree' => '1',
            'milestones' => [
                ['title' => 'Design', 'amount' => '20000', 'due_on' => today()->addWeek()->toDateString()],
                ['title' => 'Build and launch', 'amount' => '30000', 'due_on' => ''],
            ],
        ];
    }

    public function test_an_offer_is_sent_and_accepted(): void
    {
        $proposal = Proposal::factory()->create();
        $other = Proposal::factory()->create(['project_id' => $proposal->project_id]);
        $project = $proposal->project;
        $client = $project->client;

        $this->browser($client)->get("/proposals/{$proposal->id}/offer")->assertOk()->assertSee('Send an offer');
        $this->postJson("/proposals/{$proposal->id}/offer", $this->form())->assertOk();
        $offer = Offer::sole();
        $this->assertSame([50000.0, 'pending', 2], [$offer->amount, $offer->status, count($offer->milestones)]);
        $this->postJson("/proposals/{$proposal->id}/offer", $this->form())->assertStatus(422)->assertJsonPath('message', 'An offer is already waiting for this freelancer.');
        $this->postJson("/proposals/{$other->id}/offer", $this->form())->assertOk();
        $this->get("/projects/{$project->slug}/proposals?proposal={$proposal->id}")->assertSee('Offer sent');

        // The freelancer sees the offer and accepts it.
        $freelancer = $proposal->freelancer;
        $this->browser($freelancer)->get('/dashboard')->assertSee('waiting for your answer');
        $this->get('/proposals')->assertViewHas('tab', 'offers')->assertSee('Review offer');
        $this->get("/offers/{$offer->id}")->assertOk()->assertSee('Build and launch')->assertSee('Rs 50,000')->assertSee('Welcome aboard');
        $this->post("/offers/{$offer->id}/accept")->assertRedirect(route('contracts.show', Contract::sole()));

        $contract = Contract::with('milestones')->sole();
        $this->assertSame([$client->id, $freelancer->id, 'active', 50000.0], [$contract->client_id, $contract->freelancer_id, $contract->status, $contract->amount]);
        $this->assertSame([['Design', 'active'], ['Build and launch', 'pending']], $contract->milestones->map(fn ($m) => [$m->title, $m->status])->all());
        $this->assertSame(['hired', 'accepted', 'hired'], [$project->fresh()->status, $offer->fresh()->status, $proposal->fresh()->status]);
        $this->assertSame('closed', Offer::where('proposal_id', $other->id)->value('status'), 'The offer to the other freelancer ends');
        $this->get('/dashboard')->assertSee('Shop website');
        $this->get('/workspace')->assertOk()->assertSee('Shop website');
        $this->get("/workspace/{$contract->id}")->assertOk()->assertSee($client->display_name);
        $this->get('/proposals?tab=archived')->assertSee('Hired');

        // The project is filled: off Find Work, no more offers or edits.
        $this->assertSame([], $this->browser()->get('/find-work')->viewData('projects')->items());
        $this->browser($client)->get('/dashboard?tab=progress')->assertSee('Shop website');
        $this->get("/projects/{$project->slug}")->assertSee('Open contract');
        $this->get("/proposals/{$other->id}/offer")->assertRedirect();
        $this->get("/projects/{$project->slug}/edit")->assertForbidden();
        $this->post("/projects/{$project->slug}/reopen");
        $this->assertTrue($project->fresh()->isHired());
        $this->browser($other->freelancer)->post('/offers/'.Offer::where('proposal_id', $other->id)->value('id').'/accept')->assertSessionHas('error');
        $this->assertSame(1, Contract::count());
        $this->get('/proposals?tab=archived')->assertSee('Project filled');
    }

    public function test_the_terms_are_checked(): void
    {
        $proposal = Proposal::factory()->create();
        $this->browser($proposal->project->client);
        foreach ([
            'title' => ['title' => 'Hi'],
            'amount' => ['amount' => '0'],
            'start_date' => ['start_date' => today()->subDay()->toDateString()],
            'end_date' => ['end_date' => today()->subDay()->toDateString()],
            'scope' => ['scope' => 'Too short'],
            'agree' => ['agree' => null],
            'milestones' => ['amount' => '60000'],                      // milestones add up to 50,000
            'milestones.0.title' => ['milestones' => [['title' => '', 'amount' => '50000']]],
            'weekly_limit' => ['budget_type' => 'hourly', 'weekly_limit' => '200'],
        ] as $field => $changes) {
            $this->postJson("/proposals/{$proposal->id}/offer", $this->form($changes))->assertStatus(422)->assertJsonValidationErrorFor($field);
        }
        $this->assertSame(0, Offer::count());

        // Hourly: a rate and a weekly limit, no milestones.
        $this->postJson("/proposals/{$proposal->id}/offer", $this->form(['budget_type' => 'hourly', 'amount' => '1500', 'weekly_limit' => '25']))->assertOk();
        $this->assertSame([25, null, 'Rs 1,500/hr'], [Offer::sole()->weekly_limit, Offer::sole()->milestones, Offer::sole()->amount_label]);
    }

    public function test_declining_and_withdrawing(): void
    {
        $proposal = Proposal::factory()->create();
        $client = $proposal->project->client;
        $this->browser($client)->postJson("/proposals/{$proposal->id}/offer", $this->form());
        $offer = Offer::sole();

        // A reason has to be chosen; "Another reason" needs words
        $this->browser($proposal->freelancer)->post("/offers/{$offer->id}/decline", ['reason' => 'Too short'])->assertSessionHasErrorsIn('decline', 'reason_code');
        $this->post("/offers/{$offer->id}/decline", ['reason_code' => 'other'])->assertSessionHasErrorsIn('decline', 'reason');
        $this->assertSame('pending', $offer->fresh()->status);
        $this->post("/offers/{$offer->id}/decline", ['reason_code' => 'timeline', 'reason' => 'I need four weeks.']);
        $this->assertSame(['declined', 'The timeline does not work for me: I need four weeks.'], [$offer->fresh()->status, $offer->fresh()->decline_reason]);
        $this->post("/offers/{$offer->id}/accept")->assertSessionHas('error');
        $this->browser($client)->get("/projects/{$proposal->project->slug}/proposals")->assertSee('Offer declined')->assertSee('I need four weeks.')->assertSee('Edit &amp; send again', false);
        $this->get('/dashboard')->assertSee('declined your offer')->assertSee('I need four weeks.');
        $this->get("/offers/{$offer->id}")->assertSee('I need four weeks.')->assertSee("from={$offer->id}", false);

        // "Edit & send again" starts the form with the old terms
        $this->get("/proposals/{$proposal->id}/offer?from={$offer->id}")->assertOk()->assertSee('I need four weeks.')->assertSee('Send new offer')->assertSee('Edit and send again');

        $this->postJson("/proposals/{$proposal->id}/offer", $this->form())->assertOk();
        $second = Offer::latest('id')->first();
        $this->post("/offers/{$second->id}/withdraw")->assertSessionHas('status');
        $this->assertSame('withdrawn', $second->fresh()->status);
        $this->assertSame(0, Contract::count());
    }

    public function test_offers_and_contracts_are_private(): void
    {
        $proposal = Proposal::factory()->create();
        $this->browser($proposal->project->client)->postJson("/proposals/{$proposal->id}/offer", $this->form());
        $offer = Offer::sole();
        $strangerClient = User::factory()->client()->ready()->create();
        $strangerFreelancer = User::factory()->ready()->create();

        $this->browser($strangerClient)->get("/offers/{$offer->id}")->assertNotFound();
        $this->get("/proposals/{$proposal->id}/offer")->assertNotFound();
        $this->post("/offers/{$offer->id}/withdraw")->assertNotFound();
        $this->browser($strangerFreelancer)->get("/offers/{$offer->id}")->assertNotFound();
        $this->post("/offers/{$offer->id}/accept")->assertNotFound();
        $this->post("/offers/{$offer->id}/decline")->assertNotFound();

        $this->browser($proposal->freelancer)->post("/offers/{$offer->id}/accept");
        $contract = Contract::sole();
        $this->browser($strangerFreelancer)->get("/workspace/{$contract->id}")->assertNotFound();
        $this->browser($strangerClient)->get("/workspace/{$contract->id}")->assertNotFound();
        $this->get('/workspace')->assertOk()->assertDontSee($contract->title);
    }

    public function test_closing_or_removing_a_project_ends_waiting_offers(): void
    {
        $proposal = Proposal::factory()->create();
        $project = $proposal->project;
        $this->browser($project->client)->postJson("/proposals/{$proposal->id}/offer", $this->form());
        $this->post("/projects/{$project->slug}/close");
        $this->assertSame('closed', Offer::sole()->status);
        $this->browser($proposal->freelancer)->post('/offers/'.Offer::sole()->id.'/accept')->assertSessionHas('error');

        // Admin: removing ends offers too; restoring a hired project keeps it hired.
        $hired = Proposal::factory()->create();
        $this->browser($hired->project->client)->postJson("/proposals/{$hired->id}/offer", $this->form());
        $this->browser($hired->freelancer)->post('/offers/'.Offer::where('proposal_id', $hired->id)->value('id').'/accept');
        $admin = Admin::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret12345', 'role' => 'super_admin', 'is_active' => true]);
        $this->browser()->actingAs($admin, 'admin');
        $this->post("/admin/projects/{$hired->project_id}/remove", ['reason' => 'Testing the rules']);
        $this->post("/admin/projects/{$hired->project_id}/restore");
        $this->assertSame('hired', $hired->project->fresh()->status);
        $this->get("/admin/projects/{$hired->project_id}")->assertSee('Hired')->assertSee($hired->freelancer->full_name);
    }
}
