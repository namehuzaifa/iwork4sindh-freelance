<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Support\RichText;
use Tests\TestCase;

/** The formatted text boxes: only a short list of tags is kept, everything else is stripped. */
class RichTextTest extends TestCase
{
    public function test_only_safe_formatting_is_kept(): void
    {
        $this->assertSame('<h3>About me</h3><ul><li><strong>Laravel</strong></li><li><em>Vue</em></li></ul>',
            RichText::clean('<h1 style="color:red">About me</h1><ul><li><b>Laravel</b></li><li><i class="x">Vue</i></li></ul>'));
        $this->assertSame('<p>Hello link</p>',
            RichText::clean('<p onclick="steal()">Hello <a href="javascript:alert(1)">link</a><script>alert(1)</script><img src=x onerror=alert(1)></p>'));
        $this->assertSame('<p>One &lt;b&gt;two&lt;/b&gt;</p><p>Line<br>break</p>', RichText::clean("One <b>two</b>\n\nLine\nbreak"), 'Plain text keeps its words and lines');
        $clean = RichText::clean('<ol><li>First</li><li>Second</li></ol><blockquote>Note</blockquote>');
        $this->assertSame($clean, RichText::clean($clean), 'Cleaning twice changes nothing');
        $this->assertSame('<p>Hi</p><p><br></p><p>There</p>', RichText::clean('<p></p><p>Hi</p><p><br></p><p><br></p><p>There</p>'), 'Empty lines at the ends go, runs of them become one');
        $this->assertNull(RichText::clean('<p> </p>'), 'An empty box is saved as nothing');
        $this->assertSame(11, RichText::length('<p>Hello <strong>world</strong></p>'), 'Tags do not count');
    }

    public function test_a_formatted_proposal_is_saved_clean_and_shown_formatted(): void
    {
        $project = Project::factory()->create();
        $freelancer = User::factory()->ready()->create();
        $cover = '<p>I have built shops like this one.</p><ul><li>Fast delivery</li><li>Clean code</li></ul><script>alert(1)</script>';

        $this->browser($freelancer)->postJson("/projects/{$project->slug}/proposal", [
            'amount' => '45000', 'currency' => 'PKR', 'duration' => '1_to_2_weeks', 'start_date' => today()->addDay()->toDateString(),
            'cover_letter' => '<p><strong>Hi</strong></p>', 'screening_answer' => '',
        ])->assertStatus(422)->assertJsonValidationErrorFor('cover_letter');

        $this->postJson("/projects/{$project->slug}/proposal", [
            'amount' => '45000', 'currency' => 'PKR', 'duration' => '1_to_2_weeks', 'start_date' => today()->addDay()->toDateString(),
            'cover_letter' => $cover, 'screening_answer' => '',
        ] + self::SIGNED)->assertOk();
        $proposal = $freelancer->proposals()->sole();
        $this->assertSame('<p>I have built shops like this one.</p><ul><li>Fast delivery</li><li>Clean code</li></ul>', $proposal->cover_letter);

        $this->browser($project->client)->get("/projects/{$project->slug}/proposals?proposal={$proposal->id}")
            ->assertSee('<li>Fast delivery</li>', false)->assertDontSee('<script>alert(1)</script>', false);
    }
}
