<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    private function wizard(array $changes = []): array
    {
        return $changes + [
            'category' => 'dev', 'title' => 'Laravel Developer', 'experience_level' => 'expert',
            'skills' => ['PHP', 'laravel', 'Rare Thing'],
            'experiences' => [['title' => 'Developer', 'company' => 'ABC', 'country_code' => 'PK', 'started_on' => '2022-01', 'is_current' => '1', 'ended_on' => '2023-01']],
            'educations' => [['school' => 'Sindh University', 'year' => '2021']],
            'languages' => [['name' => 'Sindhi', 'level' => 'Native']],
            'hourly_rate' => '2500', 'rate_currency' => 'PKR', 'availability' => 'part_time',
            'schedule' => ['days' => ['1', '2'], 'start' => '09:00', 'end' => '17:00', 'timezone' => 'Asia/Karachi'],
            'country_code' => 'PK', 'city' => 'Sukkur', 'overview' => str_repeat('Good work. ', 12),
        ];
    }

    public function test_the_wizard_creates_the_whole_profile(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/profile/create');
        $this->get('/profile/create')->assertOk();

        $this->postJson('/profile', $this->wizard(['photo' => UploadedFile::fake()->image('me.jpg', 900, 600)]))
            ->assertOk()->assertJsonPath('redirect', route('dashboard', ['welcome' => 1]));

        $profile = $user->fresh()->freelancerProfile;
        $this->assertSame(['PHP', 'Laravel', 'Rare Thing'], $profile->skills->pluck('name')->all());
        $this->assertFalse(Skill::firstWhere('name', 'Rare Thing')->is_approved);
        $this->assertNull($profile->experiences[0]->ended_on, 'A current job has no end month');
        $this->assertSame('Sukkur', $user->fresh()->city);
        $this->assertStringEndsWith('.webp', $profile->photo_path);
        Storage::disk('public')->assertExists($profile->photo_path);
        $this->assertGreaterThan(0, $profile->strength);

        $this->browser($user)->get('/dashboard')->assertOk();
        $this->get('/profile/edit')->assertOk();
        $this->get($user->profile_url)->assertOk()->assertSee('Laravel Developer')->assertDontSee($user->email)->assertDontSee($user->phone);
    }

    public function test_the_wizard_checks_every_part(): void
    {
        $this->actingAs(User::factory()->create());
        $bad = [
            'category' => ['category' => 'nope'],
            'skills' => ['skills' => ['PHP', 'Laravel']],
            'skills.1' => ['skills' => ['PHP', 'php', 'MySQL']],
            'experiences.0.company' => ['experiences' => [['title' => 'Developer']]],
            'experiences.0.ended_on' => ['experiences' => [['title' => 'A', 'company' => 'B', 'started_on' => '2023-05', 'ended_on' => '2022-01']]],
            'languages.1.name' => ['languages' => [['name' => 'Urdu', 'level' => 'Fluent'], ['name' => 'urdu', 'level' => 'Basic']]],
            'hourly_rate' => ['hourly_rate' => '0'],
            'schedule' => ['schedule' => ['days' => ['1']]],
            'overview' => ['overview' => 'Too short'],
            'country_code' => ['country_code' => 'XX'],
            'photo' => ['photo' => UploadedFile::fake()->create('x.php', 10, 'text/x-php')],
        ];
        foreach ($bad as $field => $changes) {
            $this->postJson('/profile', $this->wizard($changes))->assertStatus(422)->assertJsonValidationErrorFor($field);
        }
        // An end month without a start month is allowed.
        $this->postJson('/profile', $this->wizard(['experiences' => [['title' => 'A', 'company' => 'B', 'ended_on' => '2022-01']]]))->assertOk();
    }

    public function test_editing_the_parts_of_a_profile(): void
    {
        Storage::fake('public');
        $user = User::factory()->ready()->create();
        $this->actingAs($user);

        $this->putJson('/profile/skills', ['skills' => ['PHP', 'MySQL', 'Laravel']])->assertOk()->assertJsonPath('skills', ['PHP', 'MySQL', 'Laravel']);
        $this->putJson('/profile/overview', ['overview' => 'short'])->assertStatus(422);

        $item = $this->postJson('/profile/items/portfolio', ['title' => 'Shop', 'url' => 'https://example.com', 'images' => [UploadedFile::fake()->image('a.png', 50, 50)]])
            ->assertOk()->json('portfolio.0');
        $path = $user->freelancerProfile->portfolioItems()->first()->images[0];
        Storage::disk('public')->assertExists($path);
        $this->putJson("/profile/items/portfolio/{$item['id']}", ['title' => 'Online shop'])->assertOk()->assertJsonPath('portfolio.0.title', 'Online shop')->assertJsonCount(1, 'portfolio.0.images');
        $this->postJson('/profile/items/portfolio', ['title' => 'Bad', 'url' => 'javascript:alert(1)'])->assertStatus(422);
        $this->deleteJson("/profile/items/portfolio/{$item['id']}")->assertOk()->assertJsonCount(0, 'portfolio');
        Storage::disk('public')->assertMissing($path);

        $this->postJson('/profile/items/languages', ['name' => 'Urdu', 'level' => 'Fluent'])->assertOk();
        $this->postJson('/profile/items/languages', ['name' => 'urdu', 'level' => 'Basic'])->assertStatus(422);
        $this->postJson('/profile/items/wrong', ['name' => 'x'])->assertNotFound();
    }

    public function test_nobody_can_change_another_profile(): void
    {
        $owner = User::factory()->ready()->create();
        $language = $owner->freelancerProfile->languages()->create(['name' => 'Urdu', 'level' => 'Fluent']);

        $this->actingAs(User::factory()->ready()->create());
        $this->putJson("/profile/items/languages/{$language->id}", ['name' => 'French', 'level' => 'Basic'])->assertNotFound();
        $this->deleteJson("/profile/items/languages/{$language->id}")->assertNotFound();
        $this->assertSame('Urdu', $language->fresh()->name);
    }

    public function test_certificates_are_private(): void
    {
        Storage::fake('local');
        $owner = User::factory()->ready()->create();
        $file = UploadedFile::fake()->createWithContent('cert.pdf', "%PDF-1.4\n%test");
        $url = $this->actingAs($owner)->postJson('/profile/items/certifications', ['name' => 'DigiSkills', 'file' => $file])->assertOk()->json('certifications.0.fileUrl');

        $this->get($url)->assertOk();
        $this->browser(User::factory()->ready()->create())->get($url)->assertNotFound();
        $this->browser()->get($url)->assertNotFound();
    }

    public function test_each_account_type_has_its_own_pages(): void
    {
        $freelancer = User::factory()->ready()->create();
        $client = User::factory()->client()->ready()->create();
        $this->actingAs($freelancer)->get('/company-profile')->assertRedirect('/dashboard');
        $this->putJson('/company-profile', [])->assertForbidden();
        $this->browser($client)->get('/profile/edit')->assertRedirect('/dashboard');
        $this->postJson('/profile', $this->wizard())->assertForbidden();
    }

    public function test_client_profile(): void
    {
        Storage::fake('public');
        $client = User::factory()->client()->create();
        $this->actingAs($client)->get('/dashboard')->assertRedirect('/company-profile');
        $this->get('/company-profile')->assertOk();

        $form = ['account_type' => 'company', 'display_name' => 'Mehran Crafts', 'about' => 'We sell handmade Ajrak, Rilli and pottery.', 'country_code' => 'PK', 'city' => 'Hala', 'logo' => UploadedFile::fake()->image('logo.png', 300, 300)];
        $this->put('/company-profile', ['about' => 'short', 'website' => 'javascript:alert(1)'] + $form)->assertSessionHasErrors(['about', 'website']);
        $this->put('/company-profile', $form)->assertRedirect(route('dashboard', ['welcome' => 1]));
        Storage::disk('public')->assertExists($client->fresh()->clientProfile->logo_path);

        $this->browser($client)->get('/dashboard')->assertOk();
        $this->browser()->get($client->fresh()->profile_url)->assertOk()->assertSee('Mehran Crafts')->assertDontSee($client->email);
    }

    public function test_hidden_accounts_have_no_public_profile(): void
    {
        $user = User::factory()->ready()->create();
        $this->get($user->profile_url)->assertOk();
        $user->forceFill(['status' => 'suspended'])->save();
        $this->get($user->profile_url)->assertNotFound();
        $this->get(User::factory()->client()->create()->profile_url)->assertNotFound();
    }

    public function test_public_pages_open(): void
    {
        User::factory()->ready()->create();
        foreach (['/', '/how-it-works', '/contact', '/faq', '/privacy', '/terms', '/login', '/signup', '/forgot-password', '/find-work', '/find-talent'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/dashboard', '/profile/edit', '/company-profile', '/settings'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_contact_form(): void
    {
        $form = ['name' => 'Ali', 'email' => 'ali@example.com', 'subject' => 'Hello', 'message' => 'I have a question.'];
        $this->post('/contact', $form)->assertSessionHas('status');
        $this->post('/contact', $form + ['website' => 'http://spam.example'])->assertSessionHas('status');
        $this->assertDatabaseCount('contact_messages', 1);
    }
}
