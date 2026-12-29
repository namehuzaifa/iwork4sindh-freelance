<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\ContractReport;
use App\Models\Milestone;
use App\Models\User;
use Tests\TestCase;

/** A contract whose work is all approved ends by itself after a week. */
class ContractEndTest extends TestCase
{
    /** Both milestones approved, the last one $daysAgo days ago. */
    private function finished(float $daysAgo): Contract
    {
        $contract = WorkspaceTest::contract();
        $contract->milestones()->update(['status' => Milestone::APPROVED, 'approved_at' => now()->subDays(20)]);
        $contract->milestones()->latest('position')->first()->forceFill(['approved_at' => now()->subHours((int) round($daysAgo * 24))])->save();

        return $contract->fresh(['client', 'freelancer']);
    }

    private function endFinished(string $answer): void
    {
        $this->artisan('contracts:end-finished')->expectsOutputToContain($answer)->assertSuccessful();
    }

    public function test_it_ends_a_week_after_the_last_milestone(): void
    {
        $contract = $this->finished(6.9);
        $this->endFinished('Ended 0 contracts');
        $this->assertTrue($contract->fresh()->isActive());
        $day = now()->subHours(166)->addDays(7)->format('j M Y');
        foreach ([$contract->client, $contract->freelancer] as $person) {
            $this->browser($person)->get("/workspace/{$contract->id}")->assertOk()->assertSee('The contract ends by itself on')->assertSee($day);
        }

        $this->travel(3)->hours();
        $this->endFinished('Ended 1 contract');
        $contract->refresh();
        $this->assertSame([Contract::COMPLETED, null], [$contract->status, $contract->ended_by]);
        $this->assertTrue($contract->endedByItself());
        $this->assertStringContainsString('All the work was approved, so the contract ended by itself. This chat is now closed.', $contract->conversation->messages()->reorder()->latest('id')->first()->body);
        foreach ([$contract->client, $contract->freelancer] as $person) {
            $this->assertTrue($person->notifications->contains(fn ($notice) => str_contains($notice->data['text'], 'ended by itself')));
            $this->browser($person)->get("/workspace/{$contract->id}")->assertOk()->assertSee('by itself, because all the work was approved')->assertSee('Leave feedback for');
            $this->post("/workspace/{$contract->id}/review", ['rating' => 5, 'comment' => 'Good work'])->assertSessionHasNoErrors();
        }
        $this->assertSame(2, $contract->reviews()->count(), 'Both can still leave feedback');
        $this->endFinished('Ended 0 contracts');
    }

    public function test_opening_the_workspace_ends_it_when_the_job_has_not_run(): void
    {
        $contract = $this->finished(8);
        $this->browser(User::factory()->client()->ready()->create())->get("/workspace/{$contract->id}")->assertNotFound();
        $this->assertTrue($contract->fresh()->isActive(), 'Only the two sides count');
        $this->browser($contract->freelancer)->get("/workspace/{$contract->id}")->assertOk()->assertSee('Completed');
        $this->assertFalse($contract->fresh()->isActive());
        $this->browser($contract->client)->post("/workspace/{$contract->id}/end", ['rating' => 5])->assertSessionHas('error', 'This contract has already ended.');
    }

    public function test_other_contracts_go_on(): void
    {
        $open = WorkspaceTest::contract();
        $open->milestones()->orderBy('position')->first()->forceFill(['status' => Milestone::APPROVED, 'approved_at' => now()->subDays(30)])->save();
        $hourly = $this->finished(30);
        $hourly->milestones()->delete();
        $hourly->forceFill(['budget_type' => 'hourly'])->save();
        $reported = $this->finished(30);
        $report = $reported->reports()->make(['reason' => 'payment', 'details' => '<p>No payment came.</p>']);
        $report->forceFill(['user_id' => $reported->freelancer_id, 'reported_user_id' => $reported->client_id])->save();

        $this->endFinished('Ended 0 contracts');
        $this->browser($reported->freelancer)->get("/workspace/{$reported->id}")->assertSee('It stays open while our team looks into your report.');
        $this->browser($reported->client)->get("/workspace/{$reported->id}")->assertOk()->assertDontSee('looks into your report')->assertDontSee('ends by itself');

        $report->forceFill(['status' => ContractReport::RESOLVED, 'handled_at' => now()])->save();
        $this->endFinished('Ended 1 contract');
        $this->assertSame(['active', 'active', 'completed'], [$open->fresh()->status, $hourly->fresh()->status, $reported->fresh()->status]);
    }

    public function test_the_days_come_from_the_settings(): void
    {
        $contract = $this->finished(3);
        config(['marketplace.auto_end_days' => 2]);
        $this->endFinished('Ended 1 contract');
        $this->assertFalse($contract->fresh()->isActive());
    }

    public function test_the_last_approval_tells_both_sides_the_date(): void
    {
        $contract = WorkspaceTest::contract();
        [$first, $last] = $contract->milestones->all();
        $date = now()->addDays(7)->format('j M Y');
        foreach ([$first, $last] as $milestone) {
            $milestone->forceFill(['status' => Milestone::SUBMITTED, 'submitted_at' => now()])->save();
            $this->browser($contract->client)->post("/workspace/{$contract->id}/milestones/{$milestone->id}/approve")->assertSessionHas('status');
            $text = $contract->conversation->messages()->reorder()->latest('id')->first()->body;
            $milestone->is($last) ? $this->assertStringContainsString("ends by itself on {$date}", $text) : $this->assertStringNotContainsString('by itself', $text);
        }
        $this->assertTrue($contract->freelancer->notifications->contains(fn ($notice) => str_contains($notice->data['text'], "ends by itself on {$date}")));
    }
}
