<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

/** Online status: green while using the site, offline at once after signing out, and "Not available" from the profile. */
class PresenceTest extends TestCase
{
    private function intro(array $changes = []): array
    {
        return $changes + [
            'category' => 'dev', 'title' => 'Laravel Developer', 'experience_level' => 'expert',
            'hourly_rate' => '2500', 'rate_currency' => 'PKR', 'availability' => 'part_time',
            'schedule' => ['days' => ['1', '2'], 'start' => '09:00', 'end' => '17:00', 'timezone' => 'Asia/Karachi'],
            'country_code' => 'PK', 'city' => 'Sukkur',
        ];
    }

    public function test_signing_in_and_out_shows_online_and_offline_at_once(): void
    {
        $freelancer = User::factory()->ready()->create();
        $freelancer->freelancerProfile->update(['online_schedule' => ['days' => [1, 2], 'start' => '09:00', 'end' => '17:00', 'timezone' => 'Asia/Karachi']]);
        $client = User::factory()->client()->ready()->create();

        $this->post('/login', ['login' => $freelancer->email, 'password' => 'secret123'])->assertRedirect('/dashboard');
        $this->assertTrue($freelancer->fresh()->isOnline());
        $this->browser($client)->get($freelancer->profile_url)->assertSee('Online now')->assertSee('Local time');

        // Signing out: offline straight away, not two minutes later
        $this->browser($freelancer)->post('/logout');
        $this->assertFalse($freelancer->fresh()->isOnline());
        $this->browser($client)->get($freelancer->profile_url)->assertDontSee('Online now')->assertSee('Offline');

        // Back again: online
        $this->travel(5)->seconds();
        $this->browser()->post('/login', ['login' => $freelancer->email, 'password' => 'secret123']);
        $this->assertTrue($freelancer->fresh()->isOnline());

        // Pages stop telling the server when they are closed: offline after two minutes
        $this->travel(3)->minutes();
        $this->assertFalse($freelancer->fresh()->isOnline());
        $this->assertStringStartsWith('Last seen', $freelancer->fresh()->presenceLabel());
    }

    public function test_the_freelancer_chooses_what_clients_see(): void
    {
        $freelancer = User::factory()->ready()->create(['last_seen_at' => now()]);
        $profile = $freelancer->freelancerProfile;
        $this->assertTrue($freelancer->isOnline());

        // Hide the green dot
        $this->actingAs($freelancer)->putJson('/profile/intro', $this->intro(['show_online' => '0']))->assertOk()->assertJsonPath('showOnline', false);
        $this->assertFalse($freelancer->fresh()->isOnline());
        $this->assertSame('Offline', $freelancer->fresh()->presenceLabel(), 'Not even "last seen"');

        // Not available until a date: no dot, the date is shown, and the freelancer comes after available ones
        $back = today()->addDays(10);
        $this->putJson('/profile/intro', $this->intro(['availability' => 'unavailable', 'away_until' => $back->toDateString(), 'show_online' => '1']))
            ->assertOk()->assertJsonPath('availabilityLabel', 'Not available until '.$back->format('j M Y'));
        $freelancer->refresh();
        $this->assertFalse($freelancer->isOnline());
        $this->assertSame('Not available until '.$back->format('j M Y'), $freelancer->presenceLabel());
        $this->browser(User::factory()->client()->ready()->create())->get($freelancer->profile_url)->assertSee('Not available until '.$back->format('j M Y'))->assertDontSee('Online now');
        $this->browser($freelancer)->putJson('/profile/intro', $this->intro(['availability' => 'unavailable', 'away_until' => today()->subDay()->toDateString()]))->assertStatus(422);

        // On that date the profile is available again by itself
        $this->travelTo($back->copy()->setTime(0, 10));
        $this->artisan('freelancers:available-again')->assertSuccessful();
        $this->assertSame(['as_needed', null], [$profile->fresh()->availability, $profile->fresh()->away_until]);

        // Choosing another availability clears the date
        $this->browser($freelancer)->putJson('/profile/intro', $this->intro(['away_until' => today()->addDays(3)->toDateString()]))->assertOk();
        $this->assertNull($profile->fresh()->away_until);
    }
}
