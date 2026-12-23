<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\User;
use App\Support\LocalTime;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Forms that keep what was typed, and where links lead people who are already logged in. */
class FormsTest extends TestCase
{
    /** What app.js sends for <form data-keep> */
    private const KEPT = ['Accept' => 'application/json', 'X-Keep-Form' => '1'];

    public function test_sign_up_in_the_background(): void
    {
        Mail::fake();
        User::factory()->ready()->create(['email' => 'taken@example.com']);
        $form = [
            'role' => 'client', 'first_name' => 'Sara', 'last_name' => 'Ali', 'email' => 'taken@example.com', 'country_code' => 'PK', 'city' => 'Karachi',
            'phone_country' => 'PK', 'phone' => '0300 1234567', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
        ];
        $this->get('/signup')->assertOk()->assertSee('data-keep', false);
        $this->post('/signup', $form, self::KEPT)->assertStatus(422)->assertJsonValidationErrors(['email' => 'This email already has an account']);
        $this->post('/signup', ['email' => 'new@example.com'] + $form, self::KEPT)->assertOk()->assertExactJson(['redirect' => route('verify.show')]);
        $this->get('/verify-email')->assertOk()->assertSee('new@example.com');
        $this->post('/signup', ['email' => 'other@example.com'] + $form)->assertRedirect('/verify-email'); // without JavaScript
    }

    public function test_work_is_submitted_in_the_background(): void
    {
        Storage::fake('local');
        $contract = WorkspaceTest::contract();
        $url = "/workspace/{$contract->id}/milestones/{$contract->milestones()->first()->id}/submit";
        $files = [UploadedFile::fake()->create('design.pdf', 200, 'application/pdf')];

        $this->browser($contract->freelancer)->post($url, ['note' => '', 'files' => $files], self::KEPT)->assertStatus(422)->assertJsonValidationErrorFor('note');
        $this->post($url, ['note' => 'The designs are ready for you.', 'files' => $files], self::KEPT)->assertExactJson(['redirect' => route('contracts.show', $contract->id)]);
        $this->get("/workspace/{$contract->id}")->assertSee('was sent to')->assertSee('design.pdf');
    }

    public function test_a_rating_is_always_chosen_by_the_person(): void
    {
        $contract = WorkspaceTest::contract();
        $this->browser($contract->client)->get("/workspace/{$contract->id}")->assertOk()->assertSee('name="rating" value=""', false);
        $this->post("/workspace/{$contract->id}/end", ['rating' => ''])->assertSessionHasErrorsIn('end', 'rating');
        $this->assertSame(Contract::ACTIVE, $contract->fresh()->status);
    }

    public function test_links_for_people_who_are_logged_in(): void
    {
        $client = User::factory()->client()->ready()->create();
        $freelancer = User::factory()->ready()->create();

        $this->browser($client)->get('/signup?role=client')->assertRedirect('/post-project');
        $this->get('/signup')->assertRedirect('/dashboard')->assertSessionMissing('status');
        $this->get('/signup?role=freelancer')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertSee('You are logged in as a client.')->assertSee('href="'.route('post-project').'">Post a project</a>', false)->assertDontSee('Create a profile');
        $this->get('/proposals')->assertRedirect('/dashboard')->assertSessionHas('status', 'That page is for freelancer accounts. You are logged in as a client.');

        $this->browser($freelancer)->get('/signup?role=freelancer')->assertRedirect('/profile/edit');
        $this->get('/post-project')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertSee('That page is for client accounts.')->assertSee('Edit my profile')->assertDontSee('Post a project');
    }

    public function test_visitors_are_asked_to_sign_up_once(): void
    {
        $freelancer = User::factory()->ready()->create();
        foreach (['/find-work', '/find-talent', "/freelancers/{$freelancer->slug}"] as $page) {
            $html = $this->browser()->get($page)->assertOk()->getContent();
            $main = strstr(strstr($html, '</header>'), '<footer', true);
            $this->assertStringNotContainsString('Sign up', $main, "{$page}: the header already has the button");
        }
    }

    public function test_price_bands_and_time_zones(): void
    {
        $this->assertSame(['Under $100', '$100 – $500', '$10/hr and above'], [Money::band([0, 100]), Money::band([100, 500]), Money::band([10, null], per: '/hr')]);
        config(['marketplace.currencies.PKR.pkr' => 1, 'marketplace.currencies.USD.pkr' => 276]);
        $this->assertSame('Rs 27,600 – Rs 138,000', Money::bandInRupees([100, 500]));
        $this->assertSame('Under Rs 2,800/hr', Money::bandInRupees([0, 10], '/hr'));
        $this->get('/find-work')->assertSee('Rs 27,600 – Rs 138,000');
        $this->get('/find-talent')->assertSee('Under Rs 2,800/hr');

        $this->assertSame(['Asia/Karachi', 'America/New_York', null], [LocalTime::zone('PK', 'Sukkur'), LocalTime::zone('US', 'New York'), LocalTime::zone('US', 'Springfield')]);
        $user = User::factory()->create(['country_code' => 'PK', 'city' => 'Karachi']);
        $this->browser($user)->get('/profile/create')->assertOk()->assertSee('"timeZone":"Asia\/Karachi"', false);
    }
}
