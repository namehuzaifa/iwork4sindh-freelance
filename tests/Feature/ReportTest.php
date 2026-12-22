<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Contract;
use App\Models\ContractReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** "Report a problem" on a contract, the admin Reports page, and old notifications going away. */
class ReportTest extends TestCase
{
    private function form(array $changes = []): array
    {
        return $changes + [
            'reason' => 'payment',
            'details' => '<p>All three milestones were approved on 10 December, but the client has not paid the Rs 32,000 we agreed.</p>',
            'files' => [UploadedFile::fake()->image('chat-screenshot.png')],
        ];
    }

    public function test_a_freelancer_reports_a_problem_with_proof_and_the_team_answers(): void
    {
        Storage::fake('local');
        $admin = Admin::create(['name' => 'Moderator', 'email' => 'mod@example.com', 'password' => 'admin-pass-1', 'role' => 'moderator']);
        $contract = WorkspaceTest::contract();
        [$client, $freelancer] = [$contract->client, $contract->freelancer];
        $url = "/workspace/{$contract->id}/report";

        // Proof and a description are needed; "work not delivered" is for clients
        $this->browser($freelancer)->get("/workspace/{$contract->id}")->assertSee('Report a problem')->assertSee('Not paying for approved work')->assertDontSee('Work not delivered');
        $this->post($url, $this->form(['files' => []]))->assertSessionHasErrorsIn('report', 'files');
        $this->post($url, $this->form(['reason' => 'delivery']))->assertSessionHasErrorsIn('report', 'reason');
        $this->post($url, $this->form(['details' => 'Not paid']))->assertSessionHasErrorsIn('report', 'details');
        $this->post($url, $this->form(['files' => [UploadedFile::fake()->create('virus.exe', 10)]]))->assertSessionHasErrorsIn('report', 'files.0');
        $this->assertSame(0, ContractReport::count());

        $this->post($url, $this->form())->assertRedirect("/workspace/{$contract->id}")->assertSessionHas('status', fn ($s) => str_contains($s, 'is not told about your report'));
        $report = ContractReport::with('files')->sole();
        $this->assertSame(['new', $freelancer->id, $client->id, 'payment'], [$report->status, $report->user_id, $report->reported_user_id, $report->reason]);
        $file = $report->files->sole();
        Storage::disk('local')->assertExists($file->path);

        // The team is told on the admin bell
        $this->assertStringContainsString('reported', $admin->notifications()->sole()->data['text']);

        // The reporter sees it is being looked at and cannot send a second one meanwhile
        $this->get("/workspace/{$contract->id}")->assertSee('You reported a problem to the iWork4Sindh team')->assertSee('chat-screenshot.png')->assertDontSee('data-modal-open="reportModal"', false);
        $this->post($url, $this->form())->assertSessionHas('error');
        $this->assertSame(1, ContractReport::count());
        $this->get($file->url)->assertOk();

        // The other side never sees the report or the proof, nor does a stranger
        $this->browser($client)->get("/workspace/{$contract->id}")->assertDontSee('reported a problem')->assertDontSee('chat-screenshot.png');
        $this->get($file->url)->assertNotFound();
        $this->browser(User::factory()->ready()->create())->get($file->url)->assertNotFound();
        $this->browser()->get($file->url)->assertNotFound();

        // An admin opens it from the bell, reviews it and answers
        $this->actingAs($admin, 'admin')->get('/admin')->assertSee('Notifications (1 new)');
        $this->get('/admin/notifications/'.$admin->notifications()->sole()->id)->assertRedirect("/admin/reports/{$report->id}");
        $this->get('/admin/reports?status=new')->assertOk()->assertSee($freelancer->display_name)->assertSee('Not paying for approved work');
        $this->get("/admin/reports/{$report->id}")->assertOk()->assertSee('Rs 32,000 we agreed')->assertSee('chat-screenshot.png');
        $this->get("/admin/contracts/{$contract->id}")->assertSee("#{$report->id} Not paying for approved work");
        $this->get($file->url)->assertOk();
        $this->put("/admin/reports/{$report->id}", ['status' => 'reviewing'])->assertSessionHas('status');
        $this->assertSame('reviewing', $report->fresh()->status);
        $this->put("/admin/reports/{$report->id}", ['status' => 'resolved', 'admin_note' => ''])->assertSessionHasErrors('admin_note');
        $this->put("/admin/reports/{$report->id}", ['status' => 'resolved', 'admin_note' => 'We spoke to the client. The payment was made on 22 December.'])->assertSessionHas('status');
        $this->assertSame(['resolved', $admin->id], [$report->fresh()->status, $report->fresh()->handled_by]);

        // The reporter reads the answer and can report again if needed
        $this->assertStringContainsString('The payment was made', $freelancer->notifications()->latest()->first()->data['text']);
        $this->browser($freelancer)->get("/workspace/{$contract->id}")->assertSee('The iWork4Sindh team answered your report')->assertSee('The payment was made on 22 December.')->assertSee('Report another problem');
        $this->browser($client)->get("/workspace/{$contract->id}")->assertDontSee('The payment was made');
    }

    public function test_a_contract_can_be_reported_for_30_days_after_it_ends(): void
    {
        Storage::fake('local');
        $contract = WorkspaceTest::contract();
        $contract->forceFill(['status' => Contract::COMPLETED, 'ended_at' => now()->subDays(31)])->save();
        $this->browser($contract->client)->get("/workspace/{$contract->id}")->assertDontSee('Report a problem');
        $this->post("/workspace/{$contract->id}/report", $this->form(['reason' => 'delivery']))->assertSessionHas('error');

        $contract->forceFill(['ended_at' => now()->subDays(5)])->save();
        $this->get("/workspace/{$contract->id}")->assertSee('Report a problem');
        $this->post("/workspace/{$contract->id}/report", $this->form(['reason' => 'delivery']))->assertSessionHas('status');
        $this->assertSame($contract->freelancer_id, ContractReport::sole()->reported_user_id);
    }

    public function test_notifications_are_deleted_after_10_days(): void
    {
        $user = User::factory()->ready()->create();
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'admin-pass-1', 'role' => 'super_admin']);
        foreach ([[$user, 11, null], [$user, 11, now()], [$user, 9, null], [$admin, 12, null], [$admin, 3, null]] as [$who, $days, $read]) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(), 'type' => 'test', 'notifiable_type' => $who->getMorphClass(), 'notifiable_id' => $who->id,
                'data' => '{"text":"Hello"}', 'read_at' => $read, 'created_at' => now()->subDays($days), 'updated_at' => now()->subDays($days),
            ]);
        }

        $this->artisan('notifications:prune')->assertSuccessful();
        $this->assertSame(1, $user->notifications()->count(), 'Read or not, old ones go');
        $this->assertSame(1, $admin->notifications()->count());
        $this->browser($user)->get('/notifications')->assertSee('deleted after 10 days');
    }
}
