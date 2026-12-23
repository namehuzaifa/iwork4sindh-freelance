<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Module 6: proposals. */
class ProposalTest extends TestCase
{
    private function form(array $changes = []): array
    {
        return $changes + self::SIGNED + [
            'amount' => '45000', 'currency' => 'PKR', 'duration' => '1_to_2_weeks', 'start_date' => today()->addDay()->toDateString(),
            'cover_letter' => str_repeat('I built three shops like this one. ', 3), 'screening_answer' => 'https://example.com/shop',
        ];
    }

    public function test_a_freelancer_sends_a_proposal_and_the_client_reads_it(): void
    {
        Storage::fake('local');
        $project = Project::factory()->create(['screening_question' => 'Share a similar shop']);
        $freelancer = User::factory()->ready()->create(['first_name' => 'Sana']);

        $this->browser($freelancer)->get("/projects/{$project->slug}")->assertSee('Submit a proposal')->assertSee('Proposals: <b>0</b>', false);
        $this->get("/projects/{$project->slug}/proposal")->assertOk()->assertSee('Share a similar shop');
        $this->postJson("/projects/{$project->slug}/proposal", $this->form(['files' => [UploadedFile::fake()->create('shop.pdf', 50)]]))
            ->assertOk()->assertJsonPath('redirect', route('proposals', ['tab' => 'active']));

        $proposal = $freelancer->proposals()->sole();
        $this->assertSame([45000.0, 'active', null], [$proposal->amount, $proposal->status, $proposal->viewed_at]);
        Storage::disk('local')->assertExists($proposal->attachments[0]->path);
        $this->get('/proposals')->assertSee($project->title)->assertSee('Submitted');
        $this->get("/projects/{$project->slug}")->assertSee('View your proposal')->assertDontSee('Submit a proposal');
        $this->get("/projects/{$project->slug}/proposal")->assertRedirect(route('proposals.show', $proposal->id));
        $this->postJson("/projects/{$project->slug}/proposal", $this->form())->assertStatus(422);
        $this->get('/find-work')->assertSee('Proposals: <b>1</b>', false);

        // The client sees it, which marks it as viewed.
        $client = $project->client;
        $this->browser($client)->get('/dashboard')->assertSee('Review proposals')->assertSee('to review');
        $this->get("/projects/{$project->slug}/proposals")->assertOk()->assertSee('Sana')->assertSee('https://example.com/shop')->assertSee('Rs 45,000');
        $this->assertNotNull($proposal->fresh()->viewed_at);
        $this->get(route('proposals.file', $proposal->attachments[0]))->assertDownload('shop.pdf');
        $this->browser($freelancer)->get('/proposals')->assertSee('Viewed by client');
        $this->get(route('proposals.file', $proposal->attachments[0]))->assertOk();

        // Nobody else can read it.
        $stranger = User::factory()->client()->ready()->create();
        $this->browser($stranger)->get("/projects/{$project->slug}/proposals")->assertNotFound();
        $this->get(route('proposals.file', $proposal->attachments[0]))->assertNotFound();
        $this->post("/proposals/{$proposal->id}/shortlist")->assertNotFound();
        $this->browser(User::factory()->ready()->create())->get("/proposals/{$proposal->id}")->assertNotFound();
        $this->browser()->get(route('proposals.file', $proposal->attachments[0]))->assertNotFound();
    }

    public function test_the_form_is_checked(): void
    {
        $project = Project::factory()->create(['screening_question' => 'Why you?']);
        $this->browser(User::factory()->ready()->create());
        foreach ([
            'amount' => ['amount' => '0'],
            'currency' => ['currency' => 'INR'],
            'duration' => ['duration' => 'forever'],
            'start_date' => ['start_date' => today()->subDay()->toDateString()],
            'cover_letter' => ['cover_letter' => 'Hire me'],
            'screening_answer' => ['screening_answer' => ''],
            'files.0' => ['files' => [UploadedFile::fake()->create('run.exe', 5)]],
        ] as $field => $changes) {
            $this->postJson("/projects/{$project->slug}/proposal", $this->form($changes))->assertStatus(422)->assertJsonValidationErrorFor($field);
        }
        $this->assertSame(0, Proposal::count());
    }

    public function test_a_bid_can_be_split_into_milestones(): void
    {
        $project = Project::factory()->create();
        $freelancer = User::factory()->ready()->create();
        $bid = fn (array $milestones, array $changes = []) => $this->form($changes + ['payment' => 'milestones', 'milestones' => $milestones]);
        $two = [['title' => 'Design', 'amount' => '15000', 'due_on' => today()->addWeek()->toDateString()], ['title' => 'Build and launch', 'amount' => '30000', 'due_on' => '']];

        $this->browser($freelancer);
        $url = "/projects/{$project->slug}/proposal";
        $this->postJson($url, $bid([]))->assertStatus(422)->assertJsonValidationErrorFor('milestones');
        $this->postJson($url, $bid($two, ['amount' => '50000']))->assertStatus(422)->assertJsonPath('errors.milestones.0', fn ($m) => str_contains($m, 'Rs 50,000'));
        $this->postJson($url, $bid([['title' => '', 'amount' => '45000']]))->assertStatus(422)->assertJsonValidationErrorFor('milestones.0.title');
        $this->postJson($url, $bid([['title' => 'Design', 'amount' => '45000', 'due_on' => today()->toDateString()]]))->assertStatus(422)->assertJsonValidationErrorFor('milestones.0.due_on');
        $this->postJson($url, $bid($two))->assertOk();
        $proposal = $freelancer->proposals()->sole();
        $this->assertSame(['Design', 'Build and launch'], array_column($proposal->milestones, 'title'));
        $this->get("/proposals/{$proposal->id}")->assertSee('Build and launch')->assertSee('Rs 30,000');

        // One payment keeps no milestones, and hourly projects have none
        $other = Project::factory()->create();
        $this->postJson("/projects/{$other->slug}/proposal", $bid($two, ['payment' => 'once']))->assertOk();
        $hourly = Project::factory()->hourly(10, 20)->create();
        $this->postJson("/projects/{$hourly->slug}/proposal", $bid($two, ['amount' => '15', 'currency' => 'USD']))->assertOk();
        $this->assertSame([null, null], $freelancer->proposals()->where('id', '!=', $proposal->id)->get()->map(fn ($p) => $p->milestones)->all());
    }

    public function test_who_can_apply(): void
    {
        $closed = Project::factory()->create(['status' => 'closed']);
        $local = Project::factory()->create(['talent_scope' => 'pakistan']);
        $open = Project::factory()->create();
        $abroad = User::factory()->ready()->create(['country_code' => 'GB']);

        $this->get("/projects/{$open->slug}/proposal")->assertRedirect('/login');
        $this->browser($abroad)->get("/projects/{$closed->slug}/proposal")->assertRedirect("/projects/{$closed->slug}");
        $this->postJson("/projects/{$closed->slug}/proposal", $this->form())->assertStatus(422)->assertJsonPath('message', 'This project is no longer accepting proposals.');
        $this->postJson("/projects/{$local->slug}/proposal", $this->form())->assertStatus(422)->assertJsonPath('message', 'This project is only for freelancers based in Pakistan.');
        $this->browser($open->client)->get("/projects/{$open->slug}/proposal")->assertRedirect('/dashboard');
        $this->get('/proposals')->assertRedirect('/dashboard');
        $this->assertSame(0, Proposal::count());
    }

    public function test_shortlist_archive_and_withdraw(): void
    {
        $proposal = Proposal::factory()->create();
        $project = $proposal->project;
        $this->browser($project->client);
        $this->post("/proposals/{$proposal->id}/shortlist")->assertSessionHas('status', 'Added to your shortlist.');
        $this->get("/projects/{$project->slug}/proposals?tab=shortlisted")->assertViewHas('proposals', fn ($list) => $list->count() === 1);
        $this->post("/proposals/{$proposal->id}/archive");
        $this->get("/projects/{$project->slug}/proposals")->assertViewHas('counts', ['all' => 0, 'shortlisted' => 0, 'archived' => 1]);
        $this->post("/proposals/{$proposal->id}/archive");
        $this->assertNull($proposal->fresh()->archived_at);

        // Withdrawn: the client no longer sees it, and the freelancer may send a new one.
        $this->browser($proposal->freelancer)->post("/proposals/{$proposal->id}/withdraw", ['reason' => 'Nonsense'])->assertSessionHasErrors('reason');
        $this->post("/proposals/{$proposal->id}/withdraw", ['reason' => 'Applied by mistake'])->assertRedirect(route('proposals', ['tab' => 'archived']));
        $this->assertSame('withdrawn', $proposal->fresh()->status);
        $this->get('/proposals?tab=archived')->assertSee('Withdrawn');
        $this->postJson("/projects/{$project->slug}/proposal", $this->form(['screening_answer' => null, 'amount' => '39000']))->assertOk();
        $this->assertSame([39000.0], $project->proposals()->pluck('amount')->all());

        $this->browser($project->client)->get("/projects/{$project->slug}/proposals")->assertViewHas('counts', ['all' => 1, 'shortlisted' => 0, 'archived' => 0]);
    }

    public function test_proposals_of_suspended_freelancers_are_hidden(): void
    {
        $proposal = Proposal::factory()->create();
        $proposal->freelancer->forceFill(['status' => 'suspended'])->save();
        $this->browser($proposal->project->client)->get("/projects/{$proposal->project->slug}/proposals")->assertSee('No proposals yet');
        $this->post("/proposals/{$proposal->id}/shortlist")->assertNotFound();
    }
}
