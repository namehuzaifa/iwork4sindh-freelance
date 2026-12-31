<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Contract;
use App\Models\Milestone;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use App\Services\Admin\Earnings;
use App\Services\Admin\People;
use Tests\TestCase;

/** What the admin panel shows about freelancers and clients: bids, contracts, milestones and money. */
class AdminNumbersTest extends TestCase
{
    private User $sana;

    private User $ali;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sana = User::factory()->ready()->create(['first_name' => 'Sana', 'last_name' => 'Rind']);
        $this->ali = User::factory()->ready()->create(['first_name' => 'Ali', 'last_name' => 'Khan']);
        $this->client = User::factory()->client()->ready()->create();
        $this->browser()->actingAs(Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'admin-pass-1', 'role' => 'super_admin']), 'admin');
    }

    /** @param  array<int, array{0: int, 1: string, 2?: int}>  $steps  [amount, status, days ago that it was approved] */
    private function contract(User $freelancer, string $title, array $steps, string $currency = 'PKR', string $status = Contract::ACTIVE, string $type = 'fixed'): Contract
    {
        $project = Project::factory()->create(['user_id' => $this->client->id, 'title' => $title]);
        $project->forceFill(['status' => Project::HIRED])->save();
        $terms = ['project_id' => $project->id, 'freelancer_id' => $freelancer->id, 'title' => $title, 'scope' => 'Work', 'budget_type' => $type, 'currency' => $currency,
            'amount' => array_sum(array_column($steps, 0)) ?: 10, 'start_date' => today()->subDays(60)];
        ($offer = new Offer)->forceFill($terms + ['status' => Offer::ACCEPTED])->save();
        ($contract = new Contract)->forceFill($terms + ['offer_id' => $offer->id, 'client_id' => $this->client->id, 'status' => $status])->save();
        foreach ($steps as $i => $step) {
            (new Milestone)->forceFill(['contract_id' => $contract->id, 'title' => "Step {$i}", 'amount' => $step[0], 'position' => $i + 1, 'status' => $step[1], 'due_on' => today()->subDay(),
                'submitted_at' => $step[1] === Milestone::PENDING ? null : now()->subDays(5), 'approved_at' => $step[1] === Milestone::APPROVED ? now()->subDays($step[2] ?? 1) : null])->save();
        }

        return $contract;
    }

    /** Three projects of Sana (one in dollars, one hourly), and one of Ali that was cancelled halfway. */
    private function work(): void
    {
        $this->contract($this->sana, 'Shop website', [[10000, Milestone::APPROVED], [5000, Milestone::SUBMITTED], [7000, Milestone::PENDING]]);
        $this->contract($this->sana, 'Logo in dollars', [[100, Milestone::APPROVED, 40]], 'USD', Contract::COMPLETED);
        $this->contract($this->sana, 'Hourly help', [], type: 'hourly');
        $this->contract($this->ali, 'Stopped app', [[2000, Milestone::APPROVED], [3000, Milestone::SUBMITTED]], status: Contract::CANCELLED);
    }

    public function test_earnings_per_project_and_in_total(): void
    {
        $this->work();
        $usd = config('marketplace.currencies.USD.pkr');
        $page = $this->get('/admin/earnings')->assertOk()->assertSee('Total of 4 projects')->assertSee('Not recorded');
        $this->assertEquals(['USD' => 100, 'PKR' => 12000], $page->viewData('totals')['earned']);
        $this->assertEquals(12000 + 100 * $usd, $page->viewData('totals')['rupees']['earned']);
        $this->assertEquals([['PKR' => 5000], ['PKR' => 7000]], [$page->viewData('totals')['waiting'], $page->viewData('totals')['to_do']], 'Nothing is open in a cancelled contract');
        $titles = fn (string $query) => collect($this->get("/admin/earnings?{$query}")->assertOk()->viewData('contracts')->items())->pluck('title')->all();
        $this->assertSame(['Logo in dollars', 'Shop website', 'Stopped app', 'Hourly help'], $titles(''), 'By value in rupees');
        $this->assertSame(['Shop website'], $titles('status=waiting'));
        $this->assertSame(['Stopped app'], $titles('q=Ali+Khan'));
        $this->assertSame(['Logo in dollars'], $titles('currency=USD'));
        $this->assertSame('Shop website', $titles('sort=waiting')[0]);

        // Between two dates: only what was approved then
        $from = today()->subDays(10)->toDateString();
        $this->assertSame(['Shop website', 'Stopped app'], $titles("from={$from}"));
        $this->assertEquals(['PKR' => 12000], $this->get("/admin/earnings?from={$from}")->viewData('totals')['earned']);
        $this->get('/admin/earnings?from=nonsense&to=2026-99-99')->assertOk();

        $rows = $this->get('/admin/earnings?by=freelancer')->assertOk()->assertSee('Share of all')->viewData('rows');
        $this->assertSame([[$this->sana->id, 3], [$this->ali->id, 1]], collect($rows->items())->map(fn ($row) => [$row->person, (int) $row->projects])->all());
        $this->assertEquals(10000 + 100 * $usd, $rows->items()[0]->earned);
        $this->assertSame([$this->client->id], collect($this->get('/admin/earnings?by=client')->assertOk()->viewData('rows')->items())->pluck('person')->all());
    }

    public function test_the_pages_of_a_person(): void
    {
        $this->work();
        Proposal::factory()->create(['user_id' => $this->sana->id, 'project_id' => Project::factory()->create(['user_id' => $this->client->id])->id]);
        foreach (['overview', 'bids', 'contracts', 'earnings', 'payments', 'services', 'reviews', 'profile', 'history'] as $tab) {
            $this->get("/admin/users/{$this->sana->id}?tab={$tab}")->assertOk();
        }
        foreach (['overview', 'projects', 'bids', 'contracts', 'earnings', 'payments', 'reviews', 'profile', 'history'] as $tab) {
            $this->get("/admin/users/{$this->client->id}?tab={$tab}")->assertOk();
        }
        $this->get("/admin/users/{$this->sana->id}?tab=earnings")->assertSee('Earned per project')->assertSee('Shop website')->assertSee('Total of 3 projects')->assertSee('Rs 37,600')->assertSee('Rs 10,000 + $100')->assertDontSee('Stopped app');
        $this->get("/admin/users/{$this->client->id}?tab=earnings")->assertSee('Paid per project')->assertSee('Total of 4 projects')->assertSee('Stopped app');

        $numbers = People::numbers($this->sana);
        $this->assertSame(['all' => 4, 'approved' => 2, 'waiting' => 1, 'working' => 0, 'later' => 1], $numbers['milestones']);
        $this->assertSame([2, 1, 1], [$numbers['overdue'], $numbers['bids']['all'], $numbers['bids']['waiting']]);
        $listed = People::freelancers()->findOrFail($this->sana->id);
        $this->assertEquals([1, 2, 1, 4, 2], [$listed->bids_count, $listed->active_contracts, $listed->completed_contracts, $listed->all_milestones, $listed->approved_milestones]);
        $this->assertEquals(Earnings::totals(Earnings::contracts()->of($this->sana))['rupees']['earned'], $listed->earned);
    }

    public function test_every_list_opens_and_can_be_searched(): void
    {
        $this->work();
        $bid = Proposal::factory()->create(['user_id' => $this->sana->id]);
        foreach (['', '?days=7', '?days=84', '?days=365', '?days=5'] as $query) {
            $this->get("/admin{$query}")->assertOk()->assertSee('Projects that earned most');
        }
        foreach (['freelancers', 'clients', 'projects', 'bids', 'contracts', 'payments', 'earnings', 'services', 'reviews', 'reports'] as $page) {
            $this->get("/admin/{$page}")->assertOk();
            $this->get("/admin/{$page}?q=100%25'\"&status=none&sort=none&busy=none")->assertOk();
        }
        $this->get('/admin/freelancers?sort=earned&busy=active')->assertSee('Sana')->assertDontSee('Ali Khan');
        $this->get('/admin/projects?q=Ali+Khan')->assertSee('Hired freelancer')->assertSee('Stopped app')->assertDontSee('Shop website');
        $this->get("/admin/bids/{$bid->id}")->assertOk()->assertSee($bid->project->title)->assertSee('I have done this kind of work');
        $this->get('/admin/payments')->assertSee('All milestones together')->assertSee('Rs 39,600')->assertSee('Rs 12,000 + $100')->assertSee('$1 = Rs 276');
        $this->get('/admin/payments?currency=PKR')->assertSee('Rs 12,000')->assertDontSee('$1 = Rs');
        $this->get('/admin/earnings')->assertSee('stages__bar', false)->assertSee('Left to do')->assertSee('Rs 12,000 + $100');
        $this->get('/admin/earnings?from='.today()->subDays(10)->toDateString())->assertDontSee('stages__bar', false);
        $this->get('/admin/payments?status=overdue')->assertSee('Shop website')->assertDontSee('Stopped app');
        $this->get('/admin/search?q=Sana')->assertOk()->assertSee('Shop website')->assertSee($bid->project->title);
        $this->get('/admin/search')->assertOk();
    }

    public function test_light_and_dark(): void
    {
        $this->get('/admin')->assertOk()->assertSee('data-theme-toggle', false)->assertDontSee('data-theme="dark"', false);
        $dark = '<html lang="en" data-theme="dark">';
        $this->withUnencryptedCookie('admin_theme', 'dark')->get('/admin')->assertOk()->assertSee($dark, false); // the cookie of before
        $this->withUnencryptedCookie('fl_theme', 'light')->get('/admin')->assertOk()->assertDontSee($dark, false);
        $this->withUnencryptedCookie('fl_theme', '"><script>')->get('/admin')->assertOk()->assertDontSee('<html lang="en" data-theme', false);
        // One choice everywhere: in the panel, on a page an admin opens from it, and as a freelancer in the same browser
        $this->withUnencryptedCookie('fl_theme', 'dark')->get('/admin/projects')->assertOk()->assertSee($dark, false);
        $this->app['auth']->shouldUse('web'); // as in a real request for a page outside the panel
        $this->get('/')->assertOk()->assertSee($dark, false)->assertSee('data-theme-toggle', false);
        $this->get('/faq')->assertOk()->assertSee($dark, false)->assertSee('data-theme-toggle', false);
        $this->browser()->actingAs($this->sana)->get('/dashboard')->assertOk()->assertSee($dark, false);
        $this->browser()->get('/')->assertOk()->assertDontSee('data-theme', false);
    }

    public function test_lists_as_files_for_excel(): void
    {
        $this->sana->forceFill(['first_name' => '=HYPERLINK("x")'])->save();
        $this->work();
        $file = $this->get('/admin/earnings/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Shop website', $file);
        $this->assertStringContainsString("'=HYPERLINK", $file, 'A name must not become a formula');
        foreach (['/admin/earnings/export?by=freelancer', '/admin/earnings/export?by=client', '/admin/payments/export', '/admin/people/freelancers/export', '/admin/people/clients/export'] as $url) {
            $this->assertStringContainsString("\n", $this->get($url)->assertOk()->streamedContent());
        }
        $this->browser()->actingAs(Admin::create(['name' => 'Mod', 'email' => 'mod@example.com', 'password' => 'admin-pass-1', 'role' => 'moderator']), 'admin');
        $this->get('/admin/earnings')->assertOk()->assertDontSee('Download CSV');
        $this->get('/admin/earnings/export')->assertForbidden();
    }
}
