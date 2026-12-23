<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Contract;
use App\Models\Conversation;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Tests\TestCase;

/** Module 7: the client accepts a bid and the contract starts on its terms. */
class HiringTest extends TestCase
{
    private const MILESTONES = [['title' => 'Design', 'amount' => 15000, 'due_on' => null], ['title' => 'Build and launch', 'amount' => 25000, 'due_on' => null]];

    /** What the "Accept bid" button sends: the terms the client has on the page. */
    private function accept(Proposal $proposal)
    {
        return $this->post("/proposals/{$proposal->id}/accept", ['terms' => $proposal->fresh()->termsKey()] + self::SIGNED);
    }

    /** An offer from before bids were accepted directly. */
    private function legacyOffer(Proposal $proposal): Offer
    {
        $offer = $proposal->project->offers()->make([
            'title' => 'Shop website', 'budget_type' => 'fixed', 'currency' => 'PKR', 'amount' => 50000, 'start_date' => today(),
            'scope' => 'Build the shop.', 'message' => 'Welcome aboard', 'milestones' => [['title' => 'Everything', 'amount' => 50000, 'due_on' => null]],
        ]);
        $offer->proposal()->associate($proposal);
        $offer->freelancer_id = $proposal->user_id;
        $offer->save();

        return $offer;
    }

    public function test_the_client_accepts_a_bid_and_the_contract_starts(): void
    {
        $proposal = Proposal::factory()->create(['milestones' => self::MILESTONES]);
        $other = Proposal::factory()->create(['project_id' => $proposal->project_id]);
        [$project, $freelancer] = [$proposal->project, $proposal->freelancer];
        $client = $project->client;

        // The only way to hire is to accept the bid as it is
        $this->browser($client)->get("/projects/{$project->slug}/proposals?proposal={$proposal->id}")->assertOk()
            ->assertSee('Accept bid')->assertSee('Build and launch')->assertSee('Rs 25,000')->assertDontSee('Send an offer')->assertDontSee('/messages/', false);
        $this->get("/proposals/{$proposal->id}/offer")->assertNotFound();
        $this->accept($proposal)->assertRedirect(route('contracts.show', Contract::sole()));

        $contract = Contract::with('milestones')->sole();
        $this->assertSame([$client->id, $freelancer->id, 'active', 40000.0], [$contract->client_id, $contract->freelancer_id, $contract->status, $contract->amount]);
        $this->assertSame([['Design', 'active'], ['Build and launch', 'pending']], $contract->milestones->map(fn ($m) => [$m->title, $m->status])->all());
        $this->assertSame(['hired', 'hired', 'active'], [$project->fresh()->status, $proposal->fresh()->status, $other->fresh()->status]);
        $this->get("/workspace/{$contract->id}")->assertOk()->assertSee('accepted the proposal. The contract started.')->assertSee('Accepted proposal');
        $this->accept($proposal)->assertSessionHas('error');
        $this->accept($other)->assertSessionHas('error', 'You already hired a freelancer for this project.');
        $this->assertSame(1, Contract::count());

        // The freelancer is told, and finds the project in the workspace without having to accept anything
        $this->assertStringContainsString('accepted your proposal', $freelancer->notifications()->sole()->data['text'] ?? json_encode($freelancer->notifications()->sole()->data));
        $this->browser($freelancer)->get('/workspace')->assertOk()->assertSee($contract->title);
        $this->get('/proposals?tab=archived')->assertSee('Hired');
        $this->browser($other->freelancer)->get('/proposals?tab=archived')->assertSee('Project filled');

        // The project is filled: off Find Work, no edits, not reopened
        $this->assertSame([], $this->browser()->get('/find-work')->viewData('projects')->items());

        // Nobody but the client and the hired freelancer sees it any more, also not with the link or in "Saved projects"
        $url = "/projects/{$project->slug}";
        $someone = User::factory()->ready()->create();
        foreach ([$other->freelancer, $someone] as $freelancerNotHired) {
            $freelancerNotHired->savedProjects()->attach($project->id, ['created_at' => now()]);
            $this->browser($freelancerNotHired)->get($url)->assertRedirect('/find-work')->assertSessionHas('status', fn ($s) => str_contains($s, 'filled'));
            $this->get('/saved')->assertOk()->assertDontSee($project->title);
        }
        $this->browser($other->freelancer)->get("/proposals/{$other->id}")->assertOk()->assertSee('Project filled')->assertDontSee('View project');
        $this->browser()->get($url)->assertRedirect('/find-work');
        $this->get('/')->assertDontSee($project->slug);
        $this->get($client->profile_url)->assertDontSee($project->slug);
        $this->browser($freelancer)->get($url)->assertOk();
        $this->browser($client)->get("/projects/{$project->slug}")->assertSee('Open contract');
        $this->get("/projects/{$project->slug}/edit")->assertForbidden();
        $this->post("/projects/{$project->slug}/reopen");
        $this->assertTrue($project->fresh()->isHired());
    }

    public function test_one_payment_and_hourly_bids(): void
    {
        $fixed = Proposal::factory()->create();
        $this->browser($fixed->project->client)->get("/projects/{$fixed->project->slug}/proposals")->assertSee('One payment of');
        $this->accept($fixed);
        $contract = Contract::with('milestones')->sole();
        $this->assertSame([[Proposal::ONE_PAYMENT, 40000.0, 'active']], $contract->milestones->map(fn ($m) => [$m->title, (float) $m->amount, $m->status])->all());

        $hourly = Proposal::factory()->create(['amount' => 15, 'currency' => 'USD', 'project_id' => Project::factory()->hourly(10, 20)]);
        $this->browser($hourly->project->client);
        $this->accept($hourly);
        $contract = Contract::with('milestones')->latest('id')->first();
        $this->assertSame(['hourly', 30, 0], [$contract->budget_type, $contract->weekly_limit, $contract->milestones->count()]);
    }

    public function test_the_freelancer_changes_the_terms_before_hiring(): void
    {
        $proposal = Proposal::factory()->create();
        [$project, $freelancer] = [$proposal->project, $proposal->freelancer];
        $old = $proposal->fresh()->termsKey();
        $terms = ['amount' => '36000', 'currency' => 'PKR', 'duration' => '1_to_2_weeks', 'start_date' => today()->addDay()->toDateString(), 'payment' => 'milestones',
            'milestones' => [['title' => 'Design', 'amount' => '16000', 'due_on' => ''], ['title' => 'Build', 'amount' => '20000', 'due_on' => '']]] + self::SIGNED;

        $this->browser($freelancer)->get("/proposals/{$proposal->id}")->assertSee('Change terms');
        $this->get("/proposals/{$proposal->id}/edit")->assertOk()->assertDontSee('name="cover_letter"', false);
        $this->putJson("/proposals/{$proposal->id}", ['amount' => '37000'] + $terms)->assertStatus(422)->assertJsonValidationErrorFor('milestones');
        $this->putJson("/proposals/{$proposal->id}", $terms)->assertOk()->assertJsonPath('redirect', route('proposals.show', $proposal->id));
        $this->assertSame([36000.0, 2], [$proposal->fresh()->amount, count($proposal->fresh()->milestones)]);
        $this->assertSame(1, $project->client->notifications()->count());
        $this->putJson("/proposals/{$proposal->id}", $terms)->assertOk();
        $this->assertSame(1, $project->client->notifications()->count(), 'Saving the same terms tells nobody');

        // The client still had the old terms on the page: nothing is accepted unseen
        $this->browser($project->client)->post("/proposals/{$proposal->id}/accept", ['terms' => $old] + self::SIGNED)->assertSessionHas('error');
        $this->post("/proposals/{$proposal->id}/accept", self::SIGNED)->assertSessionHas('error');
        $this->assertSame(0, Contract::count());
        $this->accept($proposal)->assertRedirect(route('contracts.show', Contract::sole()));
        $this->assertSame(36000.0, Contract::sole()->amount);

        // Once hired the terms are fixed
        $this->browser($freelancer)->get("/proposals/{$proposal->id}/edit")->assertRedirect(route('proposals.show', $proposal->id));
        $this->putJson("/proposals/{$proposal->id}", ['amount' => '90000', 'payment' => 'once'] + $terms)->assertStatus(422);
        $this->assertSame(36000.0, $proposal->fresh()->amount);
    }

    public function test_hiring_is_private_and_needs_an_open_project(): void
    {
        $proposal = Proposal::factory()->create();
        $strangerClient = User::factory()->client()->ready()->create();
        $strangerFreelancer = User::factory()->ready()->create();

        $this->browser($strangerClient);
        $this->accept($proposal)->assertNotFound();
        $this->browser($strangerFreelancer)->get("/proposals/{$proposal->id}/edit")->assertNotFound();
        $this->putJson("/proposals/{$proposal->id}", ['amount' => '1'])->assertNotFound();
        $this->browser($proposal->freelancer);
        $this->accept($proposal);
        $this->assertSame(0, Contract::count(), 'Freelancers cannot hire themselves');

        $this->browser($proposal->project->client)->post("/projects/{$proposal->project->slug}/close");
        $this->accept($proposal)->assertSessionHas('error');
        $this->post("/projects/{$proposal->project->slug}/reopen");
        $this->accept($proposal);
        $contract = Contract::sole();
        $this->browser($strangerFreelancer)->get("/workspace/{$contract->id}")->assertNotFound();
        $this->browser($strangerClient)->get("/workspace/{$contract->id}")->assertNotFound();
        $this->get('/workspace')->assertOk()->assertDontSee($contract->title);

        // Withdrawn bids cannot be accepted
        $withdrawn = Proposal::factory()->create();
        $withdrawn->forceFill(['status' => 'withdrawn'])->save();
        $this->browser($withdrawn->project->client);
        $this->accept($withdrawn)->assertNotFound();
        $this->assertSame(1, Contract::count());
    }

    public function test_offers_from_before_can_still_be_answered(): void
    {
        $proposal = Proposal::factory()->create();
        [$client, $freelancer] = [$proposal->project->client, $proposal->freelancer];
        $offer = $this->legacyOffer($proposal);

        $this->browser($freelancer)->get('/dashboard')->assertSee('waiting for your answer');
        $this->get('/proposals')->assertViewHas('tab', 'offers')->assertSee('Review offer');
        $this->get("/offers/{$offer->id}")->assertOk()->assertSee('Everything')->assertSee('Rs 50,000')->assertSee('Welcome aboard');
        $this->assertSame(0, Conversation::count(), 'The chat waits for the contract');
        $this->post("/offers/{$offer->id}/decline", ['reason' => 'Too short'])->assertSessionHasErrorsIn('decline', 'reason_code');
        $this->post("/offers/{$offer->id}/decline", ['reason_code' => 'other'])->assertSessionHasErrorsIn('decline', 'reason');
        $this->post("/offers/{$offer->id}/decline", ['reason_code' => 'timeline', 'reason' => 'I need four weeks.']);
        $this->assertSame(['declined', 'The timeline does not work for me: I need four weeks.'], [$offer->fresh()->status, $offer->fresh()->decline_reason]);
        $this->post("/offers/{$offer->id}/accept")->assertSessionHas('error');
        $this->browser($client)->get("/offers/{$offer->id}")->assertSee('I need four weeks.')->assertSee('Review the proposal');

        $second = $this->legacyOffer($proposal);
        $this->post("/offers/{$second->id}/withdraw")->assertSessionHas('status');
        $this->assertSame('withdrawn', $second->fresh()->status);

        $third = $this->legacyOffer($proposal);
        $stranger = User::factory()->ready()->create();
        $this->browser($stranger)->get("/offers/{$third->id}")->assertNotFound();
        $this->post("/offers/{$third->id}/accept")->assertNotFound();
        $this->post("/offers/{$third->id}/decline")->assertNotFound();
        $this->browser($freelancer)->post("/offers/{$third->id}/accept")->assertRedirect(route('contracts.show', Contract::sole()));
        $this->assertSame([50000.0, 'accepted'], [Contract::sole()->amount, $third->fresh()->status]);
        $this->get('/proposals')->assertDontSee('Review offer');
    }

    public function test_closing_or_removing_a_project(): void
    {
        $proposal = Proposal::factory()->create();
        $offer = $this->legacyOffer($proposal);
        $this->browser($proposal->project->client)->post("/projects/{$proposal->project->slug}/close");
        $this->assertSame('closed', $offer->fresh()->status);
        $this->browser($proposal->freelancer)->post("/offers/{$offer->id}/accept")->assertSessionHas('error');

        // Admin: restoring a hired project keeps it hired.
        $hired = Proposal::factory()->create();
        $this->browser($hired->project->client);
        $this->accept($hired);
        $admin = Admin::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret12345', 'role' => 'super_admin', 'is_active' => true]);
        $this->browser()->actingAs($admin, 'admin');
        $this->post("/admin/projects/{$hired->project_id}/remove", ['reason' => 'Testing the rules']);
        $this->post("/admin/projects/{$hired->project_id}/restore");
        $this->assertSame('hired', $hired->project->fresh()->status);
        $this->get("/admin/projects/{$hired->project_id}")->assertSee('Hired')->assertSee($hired->freelancer->full_name);
    }
}
