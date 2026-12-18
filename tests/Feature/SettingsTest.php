<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\EmailChanged;
use App\Notifications\SiteNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Module 10: settings, notifications and two-step login. */
class SettingsTest extends TestCase
{
    /** The code in the last email sent to $to. */
    private function codeSentTo(string $to, string $purpose): string
    {
        $code = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($to, $purpose, &$code) {
            if ($mail->hasTo($to) && $mail->purpose === $purpose) {
                $code = $mail->code;
            }

            return true;
        });
        $this->assertNotNull($code, "No {$purpose} code was sent to {$to}");

        return $code;
    }

    public function test_account_details_are_saved(): void
    {
        $user = User::factory()->ready()->create();

        $this->browser($user)->get('/settings')->assertOk()->assertSee($user->email)->assertSee('Two-step verification');
        $this->put('/settings/account', ['first_name' => 'Sana', 'last_name' => 'Rajput', 'country_code' => 'PK', 'city' => 'Hyderabad', 'phone_country' => 'PK', 'phone' => '12'])
            ->assertSessionHasErrors('phone');
        $this->put('/settings/account', ['first_name' => 'Sana', 'last_name' => 'Rajput', 'country_code' => 'PK', 'city' => 'Hyderabad', 'phone_country' => 'PK', 'phone' => '0300 1234567'])
            ->assertRedirect('/settings')->assertSessionHas('status');
        $user->refresh();
        $this->assertSame(['Sana Rajput', 'Hyderabad', '+923001234567'], [$user->full_name, $user->city, $user->phone]);
    }

    public function test_the_email_changes_only_with_a_code_from_the_new_address(): void
    {
        Mail::fake();
        Notification::fake();
        $user = User::factory()->ready()->create(['email' => 'old@example.com', 'remember_token' => 'old-token']);
        User::factory()->create(['email' => 'taken@example.com']);

        $this->browser($user)->post('/settings/email', ['email' => 'new@example.com', 'current_password' => 'wrong-pass1'])->assertSessionHasErrorsIn('email', 'current_password');
        $this->post('/settings/email', ['email' => 'Taken@Example.com', 'current_password' => 'secret123'])->assertSessionHasErrorsIn('email', 'email');
        $this->post('/settings/email', ['email' => 'old@example.com', 'current_password' => 'secret123'])->assertSessionHasErrorsIn('email', 'email');
        Mail::assertNothingSent();

        $this->post('/settings/email', ['email' => 'New@Example.com', 'current_password' => 'secret123'])->assertSessionHas('status');
        $code = $this->codeSentTo('new@example.com', 'email');
        $this->assertSame('old@example.com', $user->fresh()->email, 'Not changed until the code comes back');
        $this->get('/settings')->assertSee('We sent a 6-digit code to');

        // A second address within the minute cannot reuse the code sent to the first one
        $this->post('/settings/email', ['email' => 'other@example.com', 'current_password' => 'secret123'])->assertSessionHasErrorsIn('email', 'email');
        $this->assertSame('new@example.com', session('email_change'));

        $this->post('/settings/email/confirm', ['code' => $code === '111111' ? '222222' : '111111'])->assertSessionHasErrorsIn('emailCode', 'code');
        $this->post('/settings/email/confirm', ['code' => $code])->assertSessionHas('status', 'Your email is now new@example.com.');
        $this->assertSame('new@example.com', $user->fresh()->email);
        $this->assertNull(session('email_change'));

        // The old address hears of it, and "remember me" in other browsers ends
        Notification::assertSentOnDemand(EmailChanged::class, fn ($n, $channels, $to) => $to->routes['mail'] === 'old@example.com' && $n->newEmail === 'new@example.com');
        $this->assertNotSame('old-token', $user->fresh()->remember_token);
    }

    public function test_a_code_for_one_address_cannot_confirm_another(): void
    {
        Mail::fake();
        $user = User::factory()->ready()->create(['email' => 'old@example.com']);

        // Browser 1 asks for one address, browser 2 a minute later for another
        $this->browser($user)->post('/settings/email', ['email' => 'first@example.com', 'current_password' => 'secret123'])->assertSessionHas('status');
        $this->travel(2)->minutes();
        $this->browser($user)->post('/settings/email', ['email' => 'second@example.com', 'current_password' => 'secret123'])->assertSessionHas('status');
        $code = $this->codeSentTo('second@example.com', 'email');

        // The code proves second@, so it cannot make first@ the account's email
        $this->browser($user)->withSession(['email_change' => 'first@example.com'])
            ->post('/settings/email/confirm', ['code' => $code])->assertSessionHasErrorsIn('emailCode', 'code');
        $this->assertSame('old@example.com', $user->fresh()->email);

        $this->browser($user)->withSession(['email_change' => 'second@example.com'])
            ->post('/settings/email/confirm', ['code' => $code])->assertSessionHas('status');
        $this->assertSame('second@example.com', $user->fresh()->email);
    }

    public function test_a_code_only_works_for_what_it_was_sent_for(): void
    {
        Mail::fake();
        $user = User::factory()->ready()->create(['two_factor' => true]);
        $this->browser($user)->post('/settings/email', ['email' => 'new@example.com', 'current_password' => 'secret123']);
        $emailCode = $this->codeSentTo('new@example.com', 'email');

        // The email-change code cannot finish a login, and a new login code makes the email-change code useless
        $this->browser()->post('/login', ['login' => $user->email, 'password' => 'secret123'])->assertRedirect('/login/code');
        $this->post('/login/code', ['code' => $emailCode])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_the_password_is_changed(): void
    {
        $user = User::factory()->ready()->create();

        $this->browser($user)->put('/settings/password', ['current_password' => 'wrong-pass1', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasErrorsIn('password', 'current_password');
        $this->put('/settings/password', ['current_password' => 'secret123', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrorsIn('password', 'password');
        $this->put('/settings/password', ['current_password' => 'secret123', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertRedirect('/settings?tab=security');
        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
        $this->assertStringContainsString('Your password was changed', $user->notifications()->sole()->data['text']);

        // A Google-only account sets a password without a current one
        $google = User::factory()->ready()->create(['password' => null, 'google_id' => '123']);
        $this->browser($google)->get('/settings?tab=security')->assertSee('Set a password');
        $this->put('/settings/password', ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertSessionHas('status');
        $this->assertTrue(Hash::check('newpass123', $google->fresh()->password));
        $this->assertStringContainsString('A password was set on your account', $google->notifications()->sole()->data['text']);
    }

    public function test_two_step_login(): void
    {
        Mail::fake();
        $user = User::factory()->ready()->create();

        $this->browser($user)->put('/settings/two-step', ['enable' => 1, 'current_password' => 'wrong-pass1'])->assertSessionHasErrorsIn('twoStep', 'current_password');
        $this->put('/settings/two-step', ['enable' => 1, 'current_password' => 'secret123'])->assertSessionHas('status');
        $this->assertTrue($user->fresh()->two_factor);

        // The password alone no longer logs in
        $this->browser()->post('/login', ['login' => $user->email, 'password' => 'secret123'])->assertRedirect('/login/code');
        $this->assertGuest();
        $this->get('/login/code')->assertOk()->assertSee('Enter your log-in code');
        $this->get('/dashboard')->assertRedirect('/login');
        $code = $this->codeSentTo($user->email, 'login');
        $this->post('/login/code', ['code' => $code === '111111' ? '222222' : '111111'])->assertSessionHasErrors('code');
        $this->post('/login/code', ['code' => $code])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user->fresh());

        // Without a pending login the code page sends you back
        $this->browser()->get('/login/code')->assertRedirect('/login');
        $this->browser($user)->put('/settings/two-step', ['enable' => 0, 'current_password' => 'secret123']);
        $this->assertFalse($user->fresh()->two_factor);
        $this->browser()->post('/login', ['login' => $user->email, 'password' => 'secret123'])->assertRedirect('/dashboard');
    }

    public function test_email_settings_decide_which_notices_are_emailed(): void
    {
        Notification::fake();
        $contract = WorkspaceTest::contract();
        $freelancer = $contract->freelancer;

        $this->browser($freelancer)->putJson('/settings/emails', ['group' => 'messages', 'on' => 0])->assertOk();
        $this->putJson('/settings/emails', ['group' => 'nonsense', 'on' => 0])->assertStatus(422);
        $this->assertFalse($freelancer->fresh()->wantsEmail('messages'));
        $this->assertTrue($freelancer->fresh()->wantsEmail('offers'));
        $this->get('/settings?tab=notifications')->assertOk()->assertSee('Proposals &amp; offers', false);

        $this->browser($contract->client)->postJson('/messages/'.Conversation::sole()->id, ['body' => 'Hello!'])->assertOk();
        Notification::assertSentTo($freelancer, SiteNotification::class, fn ($n, array $channels) => $channels === ['database']);
        $milestone = $contract->milestones->sortBy('position')->first();
        $this->browser($freelancer)->post("/workspace/{$contract->id}/milestones/{$milestone->id}/submit", ['note' => 'All the designs are ready.']);
        Notification::assertSentTo($contract->client, SiteNotification::class, fn ($n, array $channels) => $channels === ['database', 'mail']);
    }

    public function test_the_notifications_page(): void
    {
        $contract = WorkspaceTest::contract();
        [$client, $freelancer] = [$contract->client, $contract->freelancer];
        $this->browser($client)->postJson('/messages/'.Conversation::sole()->id, ['body' => 'Hello!'])->assertOk();
        $notice = $freelancer->notifications()->sole();

        $this->browser($freelancer)->get('/dashboard')->assertSee('Notifications (1 new)');
        $this->get('/notifications')->assertOk()->assertSee($client->display_name)->assertSee('sent you a message')->assertSee('Mark all as read');
        $this->get("/notifications/{$notice->id}")->assertRedirect("/messages/{$contract->conversation->id}");
        $this->assertNotNull($notice->fresh()->read_at);
        $this->get('/notifications')->assertDontSee('Mark all as read');

        // Someone else's notice is not found; a link that leaves the site goes to the dashboard instead
        $this->browser($client)->get("/notifications/{$notice->id}")->assertNotFound();
        $client->notify(new SiteNotification(null, 'bi-bell', 'Test', 'went somewhere', '//evil.example/x', 'Open'));
        $this->get('/notifications/'.$client->notifications()->sole()->id)->assertRedirect('/dashboard');
        $this->post('/notifications/read')->assertRedirect();
        $this->assertSame(0, $client->unreadNotifications()->count());
    }
}
