<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Contract;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Undertaking;
use App\Models\User;
use Tests\TestCase;

/** The "Freelancing User Undertaking": the freelancer signs with the bid, the client when accepting it. */
class UndertakingTest extends TestCase
{
    private const DRAWN = 'M40 120L90 60L150 170L300 100M320 90L330 95';

    private function bid(array $changes = []): array
    {
        return $changes + self::SIGNED + [
            'amount' => '45000', 'currency' => 'PKR', 'duration' => '1_to_2_weeks', 'start_date' => today()->addDay()->toDateString(),
            'cover_letter' => str_repeat('I built three shops like this one. ', 3),
        ];
    }

    private function accept(Proposal $proposal, array $changes = [])
    {
        return $this->post("/proposals/{$proposal->id}/accept", $changes + ['terms' => $proposal->fresh()->termsKey()] + self::SIGNED);
    }

    /** A contract from before the undertaking existed: nobody signed. */
    private function oldContract(): Contract
    {
        $proposal = Proposal::factory()->create();
        /** @var Offer $offer */
        $offer = $proposal->toOffer();
        $offer->save();

        return $offer->startContract($proposal->project->client);
    }

    public function test_both_sides_sign_with_the_bid_and_when_hiring(): void
    {
        $this->travelTo('2026-12-23 15:30');
        $project = Project::factory()->create();
        $sana = User::factory()->ready()->create(['first_name' => 'Sana', 'last_name' => 'Khan']);

        // The bid form shows the text in three languages with the name filled in
        $this->browser($sana)->get("/projects/{$project->slug}/proposal")->assertOk()->assertSee('No fee. No commission.')
            ->assertSee('اقرار نامہ')->assertSee('اقرار نامو')->assertSee('value="Sana Khan"', false)->assertSee('23 December 2026');
        $this->postJson("/projects/{$project->slug}/proposal", $this->bid(['sign_name' => ' Sana  Khan ', 'sign_signature' => self::DRAWN, 'sign_language' => 'sd']))->assertOk();

        $proposal = $sana->proposals()->sole();
        $signed = $proposal->undertaking;
        $this->assertSame([$sana->id, 'Sana Khan', self::DRAWN, 'sd', '2026-12', null], [$signed->user_id, $signed->name, $signed->signature, $signed->language, $signed->version, $signed->contract_id]);
        $this->assertSame('2026-12-23 15:30', $signed->signed_at->format('Y-m-d H:i'));

        // The next bid starts with the same signature
        $this->get('/projects/'.Project::factory()->create()->slug.'/proposal')->assertSee(self::DRAWN);

        // The client sees that it is signed, but not the drawing, and signs to accept the bid
        $client = $project->client;
        $this->browser($client)->get("/projects/{$project->slug}/proposals")->assertSee('Undertaking signed by the freelancer on 23 Dec 2026')->assertDontSee(self::DRAWN);
        $this->accept($proposal, ['sign_agree' => ''])->assertSessionHasErrors('sign_agree');
        $this->accept($proposal, ['sign_signature' => ''])->assertSessionHasErrors('sign_signature');
        $this->assertSame(0, Contract::count());
        $this->accept($proposal, ['sign_name' => 'Mehran Ali'])->assertRedirect(route('contracts.show', $contract = Contract::sole()));

        $this->assertSame([$sana->id, $client->id], $contract->undertakings()->orderBy('id')->pluck('user_id')->all());
        $this->assertTrue($contract->undertakingOf($client)->isTyped());

        // Both sides see and print both signatures; nobody else does
        $this->get("/workspace/{$contract->id}?tab=terms")->assertSee(self::DRAWN)->assertSee('Mehran Ali')->assertDontSee('Please sign the undertaking');
        $this->browser($sana)->get("/workspace/{$contract->id}/undertaking")->assertOk()->assertSee(self::DRAWN)->assertSee('Mehran Ali')->assertDontSee('Not signed yet');
        $this->browser(User::factory()->ready()->create())->get("/workspace/{$contract->id}/undertaking")->assertNotFound();
        $this->browser()->get("/workspace/{$contract->id}/undertaking")->assertRedirect('/login');
        $this->actingAs(Admin::create(['name' => 'Boss', 'email' => 'boss@example.com', 'password' => 'admin-pass-1', 'role' => 'super']), 'admin')->get("/admin/contracts/{$contract->id}")->assertOk()->assertSee(self::DRAWN)->assertSee('version 2026-12');
        $this->get("/admin/contracts/{$contract->id}/undertaking")->assertOk()->assertSee('Mehran Ali');
    }

    public function test_a_bid_is_not_sent_without_a_real_signature(): void
    {
        $project = Project::factory()->create();
        $this->browser(User::factory()->ready()->create());

        foreach ([
            ['sign_agree', '0'], ['sign_name', ''], ['sign_name', '...'], ['sign_signature', ''], ['sign_signature', 'M10 10L10 10'],
            ['sign_signature', 'M10 10L300 90"/><script>alert(1)</script>'], ['sign_signature', "M10 10L300 90\n"], ['sign_signature', 'M10 10'],
            ['sign_signature', str_repeat('M10 10L300 90', 2000)], ['sign_language', 'fr'],
        ] as [$field, $value]) {
            $answer = $this->postJson("/projects/{$project->slug}/proposal", $this->bid([$field => $value]));
            // Spaces and line breaks at the ends are removed before the check, so that drawing is fine
            $value === "M10 10L300 90\n" ? $answer->assertOk() : $answer->assertStatus(422)->assertJsonValidationErrorFor($field);
        }
    }

    public function test_bids_and_contracts_from_before_the_undertaking_are_signed_later(): void
    {
        // A sent bid: together with the next change of its terms, once
        $proposal = Proposal::factory()->create();
        $terms = ['amount' => '50000', 'currency' => 'PKR', 'duration' => '1_to_2_weeks', 'start_date' => today()->toDateString()];
        $this->browser($proposal->freelancer)->get("/proposals/{$proposal->id}/edit")->assertSee('No fee. No commission.');
        $this->putJson("/proposals/{$proposal->id}", $terms)->assertStatus(422)->assertJsonValidationErrorFor('sign_agree');
        $this->putJson("/proposals/{$proposal->id}", $terms + self::SIGNED)->assertOk();
        $this->assertNotNull($proposal->fresh()->undertaking);
        $this->get("/proposals/{$proposal->id}/edit")->assertDontSee('No fee. No commission.');
        $this->putJson("/proposals/{$proposal->id}", ['amount' => '55000'] + $terms)->assertOk();

        // A running contract asks each side, and work goes on without it
        $contract = $this->oldContract();
        $this->browser($contract->client)->get("/workspace/{$contract->id}")->assertSee('Please sign the undertaking');
        $this->post("/workspace/{$contract->id}/undertaking", ['sign_name' => 'Mehran Ali'])->assertSessionHasErrors(['sign_agree', 'sign_signature']);
        $this->post("/workspace/{$contract->id}/undertaking", self::SIGNED)->assertSessionHas('status');
        $this->post("/workspace/{$contract->id}/undertaking", ['sign_name' => 'Another Name'] + self::SIGNED)->assertRedirect(); // twice: the first one counts
        $this->assertSame('Test Person', $contract->undertakings()->sole()->name);
        $this->get("/workspace/{$contract->id}")->assertDontSee('Please sign the undertaking')->assertSee('Not signed yet');
        $this->browser($contract->freelancer)->get("/workspace/{$contract->id}")->assertSee('Please sign the undertaking');
        $this->browser(User::factory()->client()->create())->post("/workspace/{$contract->id}/undertaking", self::SIGNED)->assertNotFound();
    }

    public function test_a_new_version_does_not_change_what_was_signed(): void
    {
        $contract = $this->oldContract();
        $this->browser($contract->freelancer)->post("/workspace/{$contract->id}/undertaking", self::SIGNED);

        $new = Undertaking::document();
        $new['en']['heading'] = 'The new wording.';
        config(['undertaking.current' => '2027-01', 'undertaking.versions.2027-01' => $new]);

        $this->get("/workspace/{$contract->id}/undertaking")->assertSee('No fee. No commission.')->assertDontSee('The new wording.');
        $this->browser($contract->client)->post("/workspace/{$contract->id}/undertaking", self::SIGNED);
        $this->get("/workspace/{$contract->id}/undertaking")->assertSee('No fee. No commission.')->assertSee('The new wording.');
    }
}
