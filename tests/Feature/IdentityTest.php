<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminActivity;
use App\Models\Contract;
use App\Models\IdentityCheck;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use App\Support\Identity;
use App\Support\Site;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Files;
use Tests\TestCase;

/** Identity checks (KYC): sending documents, the admin's decision, what it changes, and how the documents are protected. */
class IdentityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function mode(string $mode): void
    {
        app(Site::class)->save(['identity_mode' => $mode]);
    }

    private static function photo(string $name = 'photo.jpg', int $width = 640, int $height = 400): UploadedFile
    {
        ob_start();
        imagejpeg(imagecreatetruecolor($width, $height));

        return Files::with($name, (string) ob_get_clean());
    }

    private static function form(array $change = []): array
    {
        return array_filter($change + [
            'document' => 'cnic', 'full_name' => 'Sana Rafiq', 'number' => '42101-1234567-1', 'birth_date' => '1995-04-12', 'expires_on' => now()->addYears(3)->toDateString(),
            'front' => self::photo(), 'back' => self::photo(), 'selfie' => self::photo('selfie.jpg'), 'consent' => '1',
        ], fn ($value) => $value !== null);
    }

    private function send(User $user, array $change = []): IdentityCheck
    {
        $this->browser($user)->post('/identity', self::form($change))->assertRedirect('/identity')->assertSessionHasNoErrors();

        return $user->identityChecks()->latest('id')->firstOrFail();
    }

    private function admin(array $values = ['role' => 'super_admin']): Admin
    {
        $admin = (new Admin)->forceFill($values + ['name' => 'Admin', 'email' => uniqid().'@example.com', 'password' => 'secret-pass']);
        $admin->save();

        return $admin;
    }

    private function asAdmin(Admin $admin): static
    {
        return $this->browser()->actingAs($admin->fresh(), 'admin');
    }

    private function verified(string $role): User
    {
        $user = User::factory()->{$role}()->ready()->create();
        $user->forceFill(['identity_verified_at' => now()])->save();

        return $user;
    }

    public function test_documents_are_stored_encrypted_and_never_shown_to_others(): void
    {
        $user = User::factory()->freelancer()->ready()->create();
        $this->browser($user)->get('/identity')->assertOk()->assertSee('Send for checking')->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=()');
        $this->get('/settings')->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $check = $this->send($user);

        $this->assertEqualsCanonicalizing(['front', 'back', 'selfie'], array_keys($check->files));
        foreach ($check->files as $path) {
            $this->assertStringEndsWith('.bin', $path);
            $this->assertFalse(@getimagesizefromstring(Storage::disk('local')->get($path)), 'The file on the disk is not a picture');
        }
        $row = (array) DB::table('identity_checks')->find($check->id);
        $this->assertStringNotContainsString('4210112345671', json_encode($row));
        $this->assertStringNotContainsString('Sana Rafiq', json_encode($row));
        $this->assertStringNotContainsString('1995-04-12', json_encode($row));
        $this->assertSame(['4210112345671', '5671', '42101-1234567-1', 'Sana Rafiq'], [$check->number, $check->number_end, $check->number_label, $check->full_name]);
        $this->assertStringContainsString('These are my own documents', $check->consent);

        $this->browser($user)->get('/identity')->assertSee('We are checking your documents')->assertSee('5671')->assertDontSee('1234567');
        $this->browser($user)->get("/admin/identity/{$check->id}/front")->assertRedirect('/admin/login');
        $this->post('/identity', self::form())->assertRedirect('/identity');
        $this->assertSame(1, $user->identityChecks()->count(), 'Not twice while one is waiting');
        $this->assertCount(3, Storage::disk('local')->files('identity'));
    }

    public function test_wrong_details_and_pictures_are_refused(): void
    {
        $user = User::factory()->freelancer()->ready()->create();
        $this->withoutMiddleware(ThrottleRequests::class);
        foreach ([
            'number' => ['number' => '42101-123'], 'expires_on' => ['expires_on' => now()->subDay()->toDateString()], 'birth_date' => ['birth_date' => now()->addDay()->toDateString()],
            'back' => ['back' => null], 'selfie' => ['selfie' => null], 'consent' => ['consent' => null], 'document' => ['document' => 'licence'], 'full_name' => ['full_name' => '  '],
            'front' => ['front' => Files::with('cnic.jpg', '<?php echo 1;')],
        ] as $field => $change) {
            $this->browser($user)->post('/identity', self::form($change))->assertSessionHasErrors($field);
        }
        $this->post('/identity', self::form(['front' => self::photo('tiny.jpg', 40, 30)]))->assertSessionHasErrors('front');
        $this->post('/identity', self::form(['front' => Files::make('cnic.pdf')]))->assertSessionHasErrors('front');
        $this->post('/identity', self::form(['document' => 'passport', 'number' => 'AB1234567', 'back' => null]))->assertSessionHasErrors('country_code');
        $this->assertSame(0, IdentityCheck::count());
        $this->assertSame([], Storage::disk('local')->files('identity'));

        $check = $this->send($user, ['lifetime' => '1', 'expires_on' => null]);
        $this->assertNull($check->expires_on);
        $other = $this->send(User::factory()->client()->ready()->create(), ['document' => 'passport', 'country_code' => 'GB', 'number' => 'ab 123-4567', 'back' => self::photo()]);
        $this->assertSame(['AB1234567', 'GB', ['front', 'selfie']], [$other->number, $other->country_code, array_keys($other->pictures())]);
    }

    public function test_an_admin_approves_and_the_badge_appears(): void
    {
        $user = User::factory()->freelancer()->ready()->create(['first_name' => 'Sana', 'last_name' => 'Rafiq']);
        $super = $this->admin();
        $check = $this->send($user);
        $this->assertTrue($super->notifications()->where('data->url', "/admin/identity/{$check->id}")->exists());
        $this->browser()->get("/freelancers/{$user->slug}")->assertOk()->assertDontSee('Identity verified');

        $this->asAdmin($super)->get("/admin/identity/{$check->id}/front")->assertForbidden(); // only after the page that writes the log
        $this->get('/admin/identity')->assertOk()->assertSee('Sana Rafiq');
        $this->get("/admin/identity/{$check->id}")->assertOk()->assertSee('42101-1234567-1')->assertDontSee('The account says');
        $this->assertSame(1, AdminActivity::where('action', 'identity.opened')->count());
        $picture = $this->get("/admin/identity/{$check->id}/selfie")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('no-store', $picture->headers->get('Cache-Control'));
        $this->assertSame(640, getimagesizefromstring($picture->getContent())[0]);
        $this->get('/admin')->assertOk()->assertSee('Identities to check');

        $this->post("/admin/identity/{$check->id}/approve")->assertRedirect('/admin/identity')->assertSessionHas('status');
        $this->assertNotNull($user->fresh()->identity_verified_at);
        $this->assertSame([IdentityCheck::APPROVED, $super->id], [$check->fresh()->status, $check->fresh()->reviewed_by]);
        $this->post("/admin/identity/{$check->id}/approve")->assertSessionHas('error');
        $this->assertTrue($user->notifications()->where('data->text', 'like', '%identity is verified%')->exists());

        $this->browser()->get("/freelancers/{$user->slug}")->assertSee('Identity verified')->assertDontSee('5671');
        $this->get('/find-talent')->assertOk()->assertSee('Identity verified');
        $this->browser($user)->get('/identity')->assertSee('Your identity is verified');
        $this->get('/dashboard')->assertOk()->assertSee('badge is on your profile');
        $this->mode('off');
        $this->browser()->get("/freelancers/{$user->slug}")->assertDontSee('Identity verified');
        $this->browser($user)->get('/identity')->assertNotFound();
        $this->get('/dashboard')->assertOk()->assertDontSee('Identity verification');
    }

    public function test_a_rejection_says_what_to_correct_and_can_be_sent_again(): void
    {
        $user = User::factory()->freelancer()->ready()->create(['first_name' => 'Sana', 'last_name' => 'Khan']);
        $check = $this->send($user);
        $this->asAdmin($this->admin())->get("/admin/identity/{$check->id}")->assertSee('The account says');
        $this->post("/admin/identity/{$check->id}/reject", [])->assertSessionHasErrors('reasons');
        $this->post("/admin/identity/{$check->id}/reject", ['reasons' => ['name', 'selfie'], 'note' => 'Please use daylight.'])->assertRedirect('/admin/identity');

        $notice = $user->notifications()->latest('id')->get()->first(fn ($n) => str_contains($n->data['text'], 'could not verify'));
        $this->assertStringContainsString('Please use daylight.', $notice->data['text']);
        $this->assertStringNotContainsString('5671', json_encode($notice->data));
        $this->browser($user)->get('/dashboard')->assertSee('We could not verify your identity');
        $this->get('/identity')->assertSee('Please use daylight.')->assertSee('Correct my name')->assertSee('42101-1234567-1');
        $again = $this->send($user);
        $this->assertSame([IdentityCheck::PENDING, 2], [$again->status, $user->identityChecks()->count()]);

        // An older request cannot be decided again, a verified badge can be taken back
        $admin = $this->admin();
        $this->asAdmin($admin)->post("/admin/identity/{$check->id}/approve")->assertSessionHas('error');
        $this->post("/admin/identity/{$again->id}/approve")->assertSessionHas('status');
        $this->post("/admin/identity/{$again->id}/reject", ['note' => 'The card is false.'])->assertSessionHas('status');
        $this->assertNull($user->fresh()->identity_verified_at);
        $this->assertTrue($user->notifications()->where('data->text', 'like', '%no longer verified%')->exists());
    }

    public function test_only_chosen_admins_open_documents(): void
    {
        $check = $this->send(User::factory()->freelancer()->ready()->create());
        $moderator = $this->admin(['role' => 'moderator']);
        foreach (['/admin/identity', "/admin/identity/{$check->id}", "/admin/identity/{$check->id}/front"] as $page) {
            $this->asAdmin($moderator)->get($page)->assertForbidden();
        }
        $this->post("/admin/identity/{$check->id}/approve")->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('Identity checks');
        $this->get("/admin/users/{$check->user_id}?tab=profile")->assertOk()->assertDontSee("/admin/identity/{$check->id}");

        $super = $this->admin();
        $this->asAdmin($super)->put("/admin/admins/{$moderator->id}", ['name' => 'Mod', 'role' => 'moderator', 'is_active' => 1, 'checks_identity' => 1])->assertSessionHasNoErrors();
        $this->asAdmin($moderator)->get("/admin/identity/{$check->id}")->assertOk();
        $this->get("/admin/users/{$check->user_id}?tab=profile")->assertOk()->assertSee("/admin/identity/{$check->id}");
        $this->browser($check->user)->get('/admin/identity')->assertRedirect('/admin/login');
    }

    public function test_the_same_document_on_another_account(): void
    {
        $bad = User::factory()->freelancer()->ready()->create();
        $this->send($bad);
        $bad->forceFill(['status' => 'suspended'])->save();
        $new = User::factory()->freelancer()->ready()->create();
        $check = $this->send($new, ['number' => '4210112345671']);
        $this->asAdmin($this->admin())->get("/admin/identity/{$check->id}")->assertSee('belongs to the suspended account')->assertSee($bad->email);
        $this->post("/admin/identity/{$check->id}/approve")->assertSessionHas('error');
        $this->assertNull($new->fresh()->identity_verified_at);

        // The number is recognised after the documents were deleted
        $bad->identityCheck->forceFill(['status' => 'rejected', 'reviewed_at' => now()->subDays(40)])->save();
        $this->artisan('identity:purge')->expectsOutputToContain('1 identity check.')->assertSuccessful();
        $this->post("/admin/identity/{$check->id}/approve")->assertSessionHas('error');

        // A client account of the same person is fine
        $bad->forceFill(['status' => 'active'])->save();
        $client = $this->send(User::factory()->client()->ready()->create());
        $this->asAdmin($this->admin())->get("/admin/identity/{$client->id}")->assertOk()->assertSee('Same document');
        $this->post("/admin/identity/{$client->id}/approve")->assertSessionHas('status');
    }

    public function test_the_checked_name_cannot_be_changed(): void
    {
        $user = User::factory()->freelancer()->ready()->create(['first_name' => 'Sana', 'last_name' => 'Rafiq', 'country_code' => 'PK']);
        $change = ['first_name' => 'Bill', 'last_name' => 'Gates', 'country_code' => 'PK', 'city' => 'Karachi', 'phone_country' => 'PK', 'phone' => '0300 1234567'];
        $check = $this->send($user);
        $this->browser($user)->get('/settings')->assertSee('while we check your identity document');
        $this->put('/settings/account', $change)->assertSessionHasNoErrors();
        $this->assertSame(['Sana Rafiq', 'Karachi'], [$user->fresh()->full_name, $user->fresh()->city]);
        $this->asAdmin($this->admin())->post("/admin/identity/{$check->id}/reject", ['reasons' => ['name']]);
        $this->browser($user)->put('/settings/account', $change)->assertSessionHasNoErrors();
        $this->assertSame('Bill Gates', $user->fresh()->full_name);
        $user->forceFill(['identity_verified_at' => now()])->save();
        $this->browser($user)->put('/settings/account', ['first_name' => 'X'] + $change);
        $this->assertSame('Bill Gates', $user->fresh()->full_name);
    }

    public function test_optional_changes_nothing_about_bids_and_hiring(): void
    {
        $this->assertSame('optional', config('marketplace.identity.mode'));
        [$client, $freelancer] = [User::factory()->client()->ready()->create(), User::factory()->freelancer()->ready()->create()];
        $this->assertNull(Identity::cannotBid($freelancer));
        $this->assertNull(Identity::missingToHire($client, $freelancer));
    }

    public function test_required_a_freelancer_sends_documents_before_the_first_bid(): void
    {
        $this->mode('required');
        $freelancer = User::factory()->freelancer()->ready()->create();
        $project = Project::factory()->create();
        $bid = "/projects/{$project->slug}/proposal";
        $this->browser($freelancer)->get('/dashboard')->assertSee('You need it to send proposals');
        $this->get($bid)->assertRedirect('/identity')->assertSessionHas('error');
        $values = self::SIGNED + ['amount' => '5000', 'currency' => 'PKR', 'duration' => 'under_1_week', 'start_date' => today()->toDateString(), 'cover_letter' => str_repeat('I can do this. ', 5)];
        $this->postJson($bid, $values)->assertStatus(422)->assertJsonFragment(['message' => 'Please verify your identity first. You can send proposals as soon as your documents are sent.']);
        $this->post('/identity', self::form())->assertSessionHasNoErrors();
        $this->actingAs($freelancer->fresh())->get('/identity')->assertSee('Continue to your proposal')->assertSee($bid);
        $this->get($bid)->assertOk();
        $this->postJson($bid, $values)->assertOk();
    }

    public function test_required_a_contract_starts_only_between_verified_people(): void
    {
        $this->mode('required');
        $project = Project::factory()->create();
        $client = $project->client;
        $proposal = Proposal::factory()->for($project)->create();
        $freelancer = $proposal->freelancer;
        $page = "/projects/{$project->slug}/proposals";
        $accept = fn () => $this->browser($client)->post("/proposals/{$proposal->id}/accept", self::SIGNED + ['terms' => $proposal->fresh()->termsKey()]);

        $this->browser($client)->get($page)->assertOk()->assertSee('Verify your identity to accept a bid')->assertDontSee('acceptModal');
        $accept()->assertSessionHas('error');
        $client->forceFill(['identity_verified_at' => now()])->save();
        $this->browser($client)->get($page)->assertSee('identity is not verified yet')->assertDontSee('acceptModal');
        $accept()->assertSessionHas('error');
        $this->assertSame(0, Contract::count());

        $this->browser($client)->post("/proposals/{$proposal->id}/ask-identity")->assertSessionHas('status');
        $this->post("/proposals/{$proposal->id}/ask-identity");
        $this->assertSame(1, $freelancer->notifications()->where('data->url', '/identity')->count(), 'One notice until it is read');
        $this->browser($this->verified('client'))->post("/proposals/{$proposal->id}/ask-identity")->assertNotFound();

        $freelancer->forceFill(['identity_verified_at' => now()])->save();
        $this->browser($client)->get($page)->assertSee('acceptModal');
        $accept()->assertSessionMissing('error');
        $contract = Contract::sole();
        // Taking the badge back later does not stop the work
        $freelancer->forceFill(['identity_verified_at' => null])->save();
        $this->browser($freelancer)->get("/workspace/{$contract->id}")->assertOk();
    }

    public function test_documents_are_deleted_after_the_decision(): void
    {
        $user = User::factory()->freelancer()->ready()->create();
        $check = $this->send($user);
        $this->asAdmin($this->admin())->post("/admin/identity/{$check->id}/approve");
        $waiting = $this->send(User::factory()->client()->ready()->create(), ['number' => '4210112345672']);

        $this->travel(29)->days();
        $this->artisan('identity:purge')->expectsOutputToContain('0 identity checks.');
        $this->travel(2)->days();
        $this->artisan('identity:purge')->expectsOutputToContain('1 identity check.');
        $check->refresh();
        $this->assertSame([null, null, null, null, '5671', 'approved'], [$check->files, $check->full_name, $check->number, $check->birth_date, $check->number_end, $check->status]);
        $this->assertCount(3, Storage::disk('local')->files('identity'), 'Only those of the request that still waits');
        $this->assertTrue(Identity::badge($user->fresh()));
        $this->asAdmin($this->admin())->get("/admin/identity/{$check->id}")->assertOk()->assertSee('were deleted');
        $this->browser($user)->get('/identity')->assertOk()->assertSee('5671');

        // Files of a deleted account
        DB::table('users')->where('id', $waiting->user_id)->delete();
        foreach (Storage::disk('local')->files('identity') as $file) {
            touch(Storage::disk('local')->path($file), time() - 2 * 86400);
        }
        $this->travelBack();
        $this->artisan('identity:purge')->assertSuccessful();
        $this->assertSame([], Storage::disk('local')->files('identity'));
    }
}
