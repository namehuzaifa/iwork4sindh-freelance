<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Contract;
use App\Models\ContractEvent;
use App\Models\ContractFile;
use App\Models\Message;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Module 8: the project workspace. */
class WorkspaceTest extends TestCase
{
    /** A started contract with two milestones (Rs 20,000 and Rs 30,000). */
    public static function contract(): Contract
    {
        $proposal = Proposal::factory()->create();
        $offer = $proposal->project->offers()->make([
            'title' => 'Shop website', 'budget_type' => 'fixed', 'currency' => 'PKR', 'amount' => 50000,
            'start_date' => today(), 'end_date' => today()->addMonth(), 'scope' => 'Build the shop.', 'message' => 'Welcome',
            'milestones' => [['title' => 'Design', 'amount' => 20000, 'due_on' => null], ['title' => 'Build and launch', 'amount' => 30000, 'due_on' => null]],
        ]);
        $offer->proposal()->associate($proposal);
        $offer->freelancer_id = $proposal->user_id;
        $offer->save();

        return $offer->startContract()->fresh(['client', 'freelancer', 'milestones']);
    }

    public function test_work_is_submitted_changed_and_approved(): void
    {
        Storage::fake('local');
        $contract = self::contract();
        [$client, $freelancer] = [$contract->client, $contract->freelancer];
        [$first, $second] = $contract->milestones->sortBy('position')->values()->all();
        $url = "/workspace/{$contract->id}/milestones";

        // Only the freelancer submits work, one milestone at a time
        $this->browser($client)->post("{$url}/{$first->id}/submit", ['note' => 'Pretending to be the freelancer.']);
        $this->assertSame('active', $first->fresh()->status);
        $this->browser($freelancer)->get("/workspace/{$contract->id}")->assertOk()->assertSee('Submit work');
        $this->post("{$url}/{$first->id}/submit", ['note' => 'short'])->assertSessionHasErrorsIn('submit', 'note');
        $this->post("{$url}/{$second->id}/submit", ['note' => 'Trying the next one early.'])->assertSessionHas('error');
        $this->post("{$url}/{$first->id}/submit", [
            'note' => 'The designs are ready. See the attached file.',
            'files' => [UploadedFile::fake()->create('design.pdf', 200, 'application/pdf')],
        ])->assertRedirect("/workspace/{$contract->id}");
        $this->assertSame('submitted', $first->fresh()->status);
        $file = ContractFile::sole();
        $this->assertSame([$first->id, 'design.pdf', $freelancer->id], [$file->milestone_id, $file->name, $file->user_id]);
        Storage::disk('local')->assertExists($file->path);

        // The client asks for changes; the freelancer sends the work again; the client approves it
        $this->browser($client)->get("/workspace/{$contract->id}")->assertSee('Request changes')->assertSee('The designs are ready')->assertSee('design.pdf');
        // The top of the page only points to the milestone: the note and the buttons are there once
        $page = $this->get("/workspace/{$contract->id}")->assertSee('Review the work')->assertSee("#milestone-{$first->id}")->getContent();
        $this->assertSame([1, 1], [substr_count($page, 'The designs are ready'), substr_count($page, "milestones/{$first->id}/approve")]);
        $this->browser($freelancer)->post("{$url}/{$first->id}/approve");
        $this->assertSame('submitted', $first->fresh()->status, 'Only the client approves');

        $this->browser($client)->post("{$url}/{$first->id}/changes", ['note' => 'no'])->assertSessionHasErrorsIn('changes', 'note');
        $this->post("{$url}/{$first->id}/changes", ['note' => 'Please use our logo colours.'])->assertSessionHas('status');
        $this->assertSame(['changes', '<p>Please use our logo colours.</p>'], [$first->fresh()->status, $first->fresh()->change_note]);
        $this->post("{$url}/{$first->id}/approve")->assertSessionHas('error', 'Only submitted work can be approved.');
        $this->browser($freelancer)->get("/workspace/{$contract->id}")->assertSee('Please use our logo colours.')->assertSee('Submit revised work');
        $this->post("{$url}/{$first->id}/submit", ['note' => 'Updated with the logo colours.'])->assertSessionHas('status');
        $this->browser($client)->post("{$url}/{$first->id}/approve")->assertSessionHas('status', 'Milestone approved. The next milestone has started.');
        $this->assertSame(['approved', 'active'], [$first->fresh()->status, $second->fresh()->status]);

        $this->browser($freelancer)->post("{$url}/{$second->id}/submit", ['note' => 'The shop is live now.']);
        $this->browser($client)->post("{$url}/{$second->id}/approve")->assertSessionHas('status', fn ($s) => str_contains($s, 'All the work is done'));

        $this->assertSame(
            ['started', 'submitted', 'changes', 'submitted', 'approved', 'submitted', 'approved'],
            ContractEvent::where('contract_id', $contract->id)->orderBy('id')->pluck('type')->all(),
        );
        $this->assertContains('Changes were requested for “Design”: Please use our logo colours.', Message::whereNull('user_id')->pluck('body')->all(), 'The chat gets a note with the request');
        $this->assertSame(['submitted', 'changes', 'submitted', 'approved'], $first->updates()->orderBy('id')->pluck('type')->all(), 'Each step is kept in the history');
        $this->assertSame($first->updates()->orderBy('id')->value('id'), ContractFile::sole()->milestone_update_id, 'The file belongs to the first submission');
        $this->assertSame(3, $client->notifications()->count(), 'One for each submission');
        $this->assertSame(3, $freelancer->notifications()->count(), 'Two approvals and the change request');

        // Approved milestones count as earnings on the freelancer's dashboard
        $this->browser($freelancer)->get('/dashboard')->assertSee('Earnings overview')->assertSee('Rs 50,000');
    }

    public function test_files_are_private_to_the_contract(): void
    {
        Storage::fake('local');
        $contract = self::contract();
        $pdf = fn () => ['files' => [UploadedFile::fake()->create('brief.pdf', 50, 'application/pdf')]];

        $this->browser($contract->client)->post("/workspace/{$contract->id}/files", [])->assertSessionHasErrorsIn('files', 'files');
        $this->post("/workspace/{$contract->id}/files", $pdf())->assertRedirect("/workspace/{$contract->id}?tab=files");
        $file = ContractFile::sole();
        $this->get("/workspace-files/{$file->id}")->assertOk()->assertDownload('brief.pdf');
        $this->browser($contract->freelancer)->get("/workspace/{$contract->id}?tab=files")->assertSee('brief.pdf');
        $this->get("/workspace-files/{$file->id}")->assertOk();

        $stranger = User::factory()->client()->ready()->create();
        $this->browser($stranger)->get("/workspace-files/{$file->id}")->assertNotFound();
        $this->get("/workspace/{$contract->id}")->assertNotFound();
        $this->post("/workspace/{$contract->id}/files", $pdf())->assertNotFound();
        $this->browser()->get("/workspace-files/{$file->id}")->assertNotFound();

        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'admin-pass-1', 'role' => 'super_admin']);
        $this->actingAs($admin, 'admin')->get("/workspace-files/{$file->id}")->assertOk();
        $this->assertSame(1, ContractFile::count());
    }

    public function test_the_client_views_or_downloads_submitted_files(): void
    {
        Storage::fake('local');
        $contract = self::contract();
        $this->browser($contract->freelancer)->post("/workspace/{$contract->id}/milestones/{$contract->milestones()->first()->id}/submit", [
            'note' => 'The design is ready for you to review.',
            'files' => [
                UploadedFile::fake()->create('design.png', 40, 'image/png'), UploadedFile::fake()->create('notes.PDF', 40, 'application/pdf'),
                UploadedFile::fake()->create('source.zip', 40, 'application/zip'), UploadedFile::fake()->createWithContent('page.txt', '<script>alert(1)</script>'),
            ],
        ])->assertSessionHasNoErrors();
        [$png, $pdf, $zip, $txt] = ContractFile::orderBy('id')->get()->all();

        $page = $this->browser($contract->client)->get("/workspace/{$contract->id}")->assertOk();
        foreach ([$png, $pdf, $txt] as $file) {
            $page->assertSee("View {$file->name}")->assertSee("Download {$file->name}")->assertSee("/workspace-files/{$file->id}?view=1", false);
        }
        $page->assertSee('Download source.zip')->assertDontSee('View source.zip');

        $view = $this->get("/workspace-files/{$png->id}?view=1")->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline', $view->headers->get('Content-Disposition'));
        $this->assertStringContainsString('sandbox', $view->headers->get('Content-Security-Policy'));
        $this->get("/workspace-files/{$pdf->id}?view=1")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('text/plain', $this->get("/workspace-files/{$txt->id}?view=1")->headers->get('Content-Type'), 'A page inside a text file is shown as text');
        $this->get("/workspace-files/{$zip->id}?view=1")->assertDownload('source.zip');
        $this->get("/workspace-files/{$png->id}")->assertDownload('design.png');

        $this->browser(User::factory()->client()->ready()->create())->get("/workspace-files/{$png->id}?view=1")->assertNotFound();
    }

    public function test_ending_a_contract_and_leaving_feedback(): void
    {
        $contract = self::contract();
        [$client, $freelancer] = [$contract->client, $contract->freelancer];
        $milestone = $contract->milestones->sortBy('position')->first();

        $this->browser($freelancer)->post("/workspace/{$contract->id}/review", ['rating' => 5])->assertSessionHas('error');
        $this->browser($client)->post("/workspace/{$contract->id}/end", ['rating' => 6])->assertSessionHasErrorsIn('end', 'rating');
        $this->assertTrue($contract->fresh()->isActive());
        $this->post("/workspace/{$contract->id}/end", ['rating' => 5, 'comment' => 'Great work, always on time.'])->assertSessionHas('status');
        $contract->refresh();
        $this->assertSame(['completed', $client->id], [$contract->status, $contract->ended_by]);
        $this->post("/workspace/{$contract->id}/end", ['rating' => 4])->assertSessionHas('error', 'This contract has already ended.');
        $this->post("/workspace/{$contract->id}/review", ['rating' => 4])->assertSessionHas('error', 'You already left feedback for this contract.');
        $this->assertSame(1, Review::count());

        // Nothing more happens in an ended contract, apart from the other side's feedback
        $this->browser($freelancer)->get("/workspace/{$contract->id}")->assertSee('Leave feedback for');
        $this->post("/workspace/{$contract->id}/milestones/{$milestone->id}/submit", ['note' => 'Sending this a bit late.'])->assertSessionHas('error', 'This contract has ended.');
        $this->post("/workspace/{$contract->id}/review", ['rating' => 4, 'comment' => 'Clear brief and quick answers.'])->assertSessionHas('status');
        $this->assertSame(2, Review::count());

        // The feedback is public on both profiles
        $this->browser()->get($freelancer->profile_url)->assertOk()->assertSee('Great work, always on time.')->assertSee('1 review')->assertSee('Shop website');
        $this->get($client->profile_url)->assertOk()->assertSee('Clear brief and quick answers.')->assertSee('4.0 (1 review)');
        $this->get('/find-talent')->assertSee('5.0');
    }
}
