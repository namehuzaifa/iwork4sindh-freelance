<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    private function form(array $changes = []): array
    {
        return $changes + [
            'role' => 'freelancer', 'first_name' => 'Ali', 'last_name' => 'Khan', 'email' => 'Ali@Example.com',
            'country_code' => 'PK', 'city' => 'Karachi', 'phone_country' => 'PK', 'phone' => '0300 1234567',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
        ];
    }

    private function code(): string
    {
        $code = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    public function test_signup_needs_the_emailed_code_before_login(): void
    {
        Mail::fake();
        $this->post('/signup', $this->form())->assertRedirect('/verify-email');
        $this->assertGuest();

        $user = User::firstWhere('email', 'ali@example.com');
        $this->assertSame('+923001234567', $user->phone);
        $this->assertNull($user->email_verified_at);

        $code = $this->code();
        $wrong = $code === '111111' ? '222222' : '111111';
        $this->post('/verify-email', ['code' => $wrong])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/verify-email', ['code' => $code])->assertRedirect('/profile/create');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_the_code_is_locked_after_five_wrong_tries(): void
    {
        Mail::fake();
        $this->post('/signup', $this->form());
        $code = $this->code();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/verify-email', ['code' => $code === '111111' ? '222222' : '111111']);
        }

        $this->post('/verify-email', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_the_code_expires(): void
    {
        Mail::fake();
        $this->post('/signup', $this->form());
        $this->travel(11)->minutes();
        $this->post('/verify-email', ['code' => $this->code()])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_signup_rejects_bad_input(): void
    {
        $this->post('/signup', $this->form([
            'role' => 'admin', 'phone' => '12', 'password' => 'short', 'terms' => '', 'city' => '',
        ]))->assertSessionHasErrors(['role', 'phone', 'password', 'terms', 'city']);

        User::factory()->create(['email' => 'ali@example.com']);
        $this->post('/signup', $this->form())->assertSessionHasErrors('email');
    }

    public function test_an_unconfirmed_signup_does_not_block_the_real_owner(): void
    {
        Mail::fake();
        User::factory()->unverified()->create(['email' => 'ali@example.com', 'first_name' => 'Someone']);
        $this->post('/signup', $this->form())->assertRedirect('/verify-email');
        $this->assertSame(['Ali'], User::where('email', 'ali@example.com')->pluck('first_name')->all());
    }

    public function test_login_with_email_or_phone(): void
    {
        $user = User::factory()->ready()->create(['phone' => '+923001234567']);
        foreach ([$user->email, '0300-1234567', '+92 300 1234567'] as $login) {
            $this->post('/login', ['login' => $login, 'phone_country' => 'PK', 'password' => 'secret123'])->assertRedirect('/dashboard');
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
            $this->assertGuest();
        }

        $this->post('/login', ['login' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('login');
    }

    public function test_login_is_limited_after_five_wrong_tries(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => $user->email, 'password' => 'wrong']);
        }
        $this->post('/login', ['login' => $user->email, 'password' => 'secret123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_one_account_is_limited_even_from_many_addresses(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 10) as $i) { // each try from another address, the email written in another way
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->post('/login', ['login' => $i % 2 ? " {$user->email}" : ucfirst($user->email), 'password' => "wrong{$i}"])->assertSessionHasErrors('login');
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post('/login', ['login' => strtoupper($user->email), 'password' => 'secret123'])->assertSessionHasErrors('login');
        $this->assertStringStartsWith('Too many tries.', session('errors')->first('login'));
        $this->assertGuest();

        // Another account from the same addresses is not affected
        $other = User::factory()->create();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->post('/login', ['login' => $other->email, 'password' => 'secret123'])->assertRedirect('/dashboard');
    }

    public function test_suspended_people_cannot_log_in_and_are_logged_out(): void
    {
        $user = User::factory()->ready()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->forceFill(['status' => 'suspended'])->save();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['login' => $user->email, 'password' => 'secret123'])->assertSessionHasErrors('login');
    }

    public function test_password_reset(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $answer = $this->post('/forgot-password', ['email' => $user->email])->getSession()->get('status');
        $this->assertSame($answer, $this->post('/forgot-password', ['email' => 'nobody@example.com'])->getSession()->get('status'));

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });
        $new = ['token' => $token, 'email' => $user->email, 'password' => 'newpass99', 'password_confirmation' => 'newpass99'];
        $this->post('/reset-password', ['token' => 'bad'] + $new)->assertSessionHasErrors('email');
        $this->post('/reset-password', $new)->assertRedirect('/login');
        $this->post('/login', ['login' => $user->email, 'password' => 'newpass99'])->assertRedirect('/dashboard');
    }

    public function test_a_changed_password_logs_out_other_browsers(): void
    {
        $user = User::factory()->ready()->create();
        $this->post('/login', ['login' => $user->email, 'password' => 'secret123']);
        $this->get('/dashboard')->assertOk();

        User::find($user->id)->update(['password' => 'changed-elsewhere1']);
        $this->app['auth']->forgetGuards();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    private function fakeGoogle(array $token = []): void
    {
        config(['services.google.client_id' => 'our-client']);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response($token + ['aud' => 'our-client', 'sub' => 'g-1', 'email' => 'Ali@gmail.com', 'email_verified' => 'true']),
            'www.googleapis.com/*' => Http::response(['given_name' => 'Ali', 'family_name' => 'Khan']),
        ]);
    }

    public function test_google_signup_then_login(): void
    {
        $this->fakeGoogle();
        $this->postJson('/auth/google', ['access_token' => 't', 'role' => 'client'])->assertOk()->assertJsonPath('redirect', route('signup', ['google' => 1, 'role' => 'client']));
        $this->assertGuest();

        // The typed address is ignored: only the one Google confirmed counts.
        $this->post('/signup', $this->form(['google' => '1', 'role' => 'client', 'email' => 'other@example.com', 'password' => null]))->assertRedirect('/company-profile');
        $user = User::firstWhere('email', 'ali@gmail.com');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->password);

        $this->post('/logout');
        $this->postJson('/auth/google', ['access_token' => 't'])->assertOk()->assertJsonPath('redirect', route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_tokens_made_for_another_site_are_refused(): void
    {
        User::factory()->create(['email' => 'ali@gmail.com']);
        $this->fakeGoogle(['aud' => 'another-site']);
        $this->postJson('/auth/google', ['access_token' => 't'])->assertStatus(422);
        $this->assertGuest();
    }

    public function test_google_does_not_log_in_suspended_people(): void
    {
        User::factory()->create(['email' => 'ali@gmail.com'])->forceFill(['status' => 'suspended'])->save();
        $this->fakeGoogle();
        $this->postJson('/auth/google', ['access_token' => 't'])->assertForbidden();
        $this->assertGuest();
    }

    public function test_each_form_has_its_own_limit(): void
    {
        for ($i = 0; $i < 11; $i++) {
            $contact = $this->post('/contact');
        }
        $contact->assertTooManyRequests();
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status');
        $this->post('/signup')->assertSessionHasErrors('email');
    }
}
