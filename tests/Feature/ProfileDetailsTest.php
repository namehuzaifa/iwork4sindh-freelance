<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use App\Support\LinkedAccount;
use App\Support\LocalTime;
use App\Support\YouTube;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The fuller profile: portfolio projects with their own page, video, linked accounts, who can see it, and client facts. */
class ProfileDetailsTest extends TestCase
{
    private const ITEMS = '/profile/items/portfolio';

    /** A picture with the left half red and the right half blue. */
    private function picture(int $width, int $height): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, intdiv($width, 2) - 1, $height, imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, intdiv($width, 2), 0, $width, $height, imagecolorallocate($image, 0, 0, 255));
        ob_start();
        imagepng($image);

        return UploadedFile::fake()->createWithContent('shot.png', (string) ob_get_clean());
    }

    /** "red", "blue" or "white" at a point of a saved picture. */
    private function colour(string $path, int $x, int $y): string
    {
        $c = imagecolorsforindex($image = imagecreatefromstring(Storage::disk('public')->get($path)), imagecolorat($image, $x, $y));

        return match (true) {
            $c['red'] > 200 && $c['blue'] > 200 => 'white',
            $c['red'] > 150 => 'red',
            $c['blue'] > 150 => 'blue',
            default => implode(',', $c),
        };
    }

    public function test_a_portfolio_project_is_published_with_its_thumbnail_and_its_own_page(): void
    {
        Storage::fake('public');
        $user = User::factory()->ready()->create();
        $this->actingAs($user)->get('/profile/portfolio/create')->assertOk()->assertSee('Add a portfolio project');

        $answer = $this->postJson(self::ITEMS, [
            'title' => 'Ajrak shop', 'role' => 'Front-end developer', 'url' => 'https://example.com/shop', 'skills' => ['Laravel', 'Vue'],
            'description' => '<p>First line</p><script>alert(1)</script><ul><li>Fast</li></ul>',
            'images' => [$this->picture(1000, 500), $this->picture(300, 1200)],
            'order' => ['new:1', 'new:0'], 'cover' => 1, 'crop' => ['x' => 0.5, 'y' => 0, 'w' => 0.5], // the right half of the wide picture
        ])->assertOk()->json();
        $item = $user->freelancerProfile->portfolioItems()->sole();
        $page = "/freelancers/{$user->slug}/portfolio/{$item->id}";
        $this->assertSame(url($page), $answer['itemUrl']);
        $this->assertSame([300, 1000], array_map(fn ($path) => getimagesizefromstring(Storage::disk('public')->get($path))[0], $item->images), 'In the chosen order');
        $this->assertSame([800, 600], array_slice(getimagesizefromstring(Storage::disk('public')->get($item->thumbnail)), 0, 2));
        $this->assertSame(['blue', 'blue'], [$this->colour($item->thumbnail, 20, 20), $this->colour($item->thumbnail, 780, 300)]);

        // The profile shows the card without the long description; the project's page has everything
        $this->browser()->get($user->profile_url)->assertOk()->assertSee('Ajrak shop')->assertSee('Front-end developer')->assertSee($page)->assertDontSee('First line');
        $this->get($page)->assertOk()->assertSee('<li>Fast</li>', false)->assertSee('Vue')->assertSee('https://example.com/shop')
            ->assertSee('Published on '.now()->format('j M Y'))->assertSee('Report an issue')->assertDontSee('alert(1)')->assertDontSee($user->email);
        $this->get("/freelancers/{$user->slug}/portfolio/999")->assertNotFound();
        $this->get('/freelancers/'.User::factory()->ready()->create()->slug."/portfolio/{$item->id}")->assertNotFound();
    }

    public function test_editing_a_portfolio_project(): void
    {
        Storage::fake('public');
        $user = User::factory()->ready()->create();
        $this->actingAs($user)->postJson(self::ITEMS, ['title' => 'Site', 'skills' => ['PHP'], 'images' => [$this->picture(400, 300), $this->picture(1000, 250)]])->assertOk();
        $item = $user->freelancerProfile->portfolioItems()->sole();
        [$first, $second] = $item->images;
        $this->assertSame($first, $item->crop['image'], 'The first picture is the thumbnail until another is chosen');
        $url = self::ITEMS."/{$item->id}";
        $this->get("/profile/portfolio/{$item->id}/edit")->assertOk()->assertSee(basename($second));

        // Zoomed out: the whole wide picture fits and the rest is white
        $old = $item->thumbnail;
        $this->putJson($url, ['title' => 'Site 2', 'order' => [basename($second), basename($first)], 'cover' => 0, 'crop' => ['x' => 0, 'y' => -1, 'w' => 1]])->assertOk();
        $item->refresh();
        $this->assertSame([[$second, $first], ['PHP']], [$item->images, $item->skills], 'What is not sent stays');
        $this->assertSame(['white', 'red', 'blue', 'white'], [$this->colour($item->thumbnail, 50, 50), $this->colour($item->thumbnail, 50, 300), $this->colour($item->thumbnail, 750, 300), $this->colour($item->thumbnail, 50, 550)]);
        Storage::disk('public')->assertMissing($old);

        // Taking the thumbnail's picture out falls back to the next one; a made-up name adds nothing
        $this->putJson($url, ['title' => 'Site 2', 'skills' => '', 'order' => [basename($first), '../../avatars/other.webp']])->assertOk();
        $item->refresh();
        $this->assertSame([[$first], $first, []], [$item->images, $item->crop['image'], $item->skills ?? []]);
        Storage::disk('public')->assertMissing($second)->assertExists($first)->assertExists($item->thumbnail);

        $this->putJson($url, ['title' => 'Site 2', 'order' => ''])->assertOk();
        $this->assertSame([[], null], [$item->refresh()->images, $item->thumbnail]);
        $this->assertSame([], Storage::disk('public')->allFiles('portfolio'));

        $many = array_map(fn () => UploadedFile::fake()->image('a.png', 20, 20), range(1, 11));
        $this->postJson(self::ITEMS, ['title' => 'Many', 'images' => $many])->assertJsonValidationErrorFor('images');
        $this->postJson(self::ITEMS, ['title' => 'Bad crop', 'crop' => ['x' => 0, 'y' => 0, 'w' => 0]])->assertJsonValidationErrorFor('crop.w');

        // Only the owner opens the editor
        $this->browser(User::factory()->ready()->create())->get("/profile/portfolio/{$item->id}/edit")->assertNotFound();
        $this->putJson($url, ['title' => 'Mine now'])->assertNotFound();
        $this->browser()->get("/profile/portfolio/{$item->id}/edit")->assertRedirect('/login');
    }

    public function test_work_and_education_have_a_description_and_dates(): void
    {
        $user = User::factory()->ready()->create();
        $this->actingAs($user);
        $this->postJson('/profile/items/experiences', ['title' => 'Developer', 'company' => 'ABC', 'description' => '<p>Built <b>shops</b></p><img src=x onerror=alert(1)>'])
            ->assertOk()->assertJsonPath('experiences.0.description', '<p>Built <strong>shops</strong></p>');
        $this->postJson('/profile/items/experiences', ['title' => 'A', 'company' => 'B', 'description' => str_repeat('a', 2001)])->assertJsonValidationErrorFor('description');

        $school = ['school' => 'Sindh University', 'degree' => 'Bachelor of Science (BS)', 'area' => 'Computer Science', 'start_year' => '2018', 'year' => '2022', 'description' => 'Final project: a chat app'];
        $this->postJson('/profile/items/educations', $school)->assertOk()->assertJsonPath('educations.0.heading', 'Bachelor of Science (BS), Computer Science')
            ->assertJsonPath('educations.0.summary', 'Sindh University · 2018 – 2022');
        $this->postJson('/profile/items/educations', ['year' => '2017'] + $school)->assertJsonValidationErrorFor('year');
        $this->postJson('/profile/items/educations', ['school' => 'IBA', 'start_year' => date('Y'), 'year' => date('Y') + 4])->assertOk()
            ->assertJsonPath('educations.0.summary', 'IBA · '.date('Y').' – '.(date('Y') + 4).' (expected)');
        $this->postJson('/profile/items/educations', ['school' => 'NED', 'start_year' => '2020'])->assertOk()->assertJsonPath('educations.0.summary', 'NED · 2020 – Present');
        $this->postJson('/profile/items/educations', ['school' => 'Old entry', 'year' => '2010'])->assertOk()->assertJsonPath('educations.3.summary', 'Old entry · 2010');

        $this->browser()->get($user->profile_url)->assertOk()->assertSee('Built <strong>shops</strong>', false)->assertSee('Final project: a chat app');
    }

    public function test_introduction_video(): void
    {
        foreach (['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5', 'youtu.be/dQw4w9WgXcQ?si=x', 'https://m.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube.com/live/dQw4w9WgXcQ'] as $address) {
            $this->assertSame('dQw4w9WgXcQ', YouTube::id($address), $address);
        }
        foreach (['https://vimeo.com/123456789', 'https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com/@someone', 'https://youtu.be/"><script>', 'hello', 'https://www.youtube.com/watch?v[]=a'] as $address) {
            $this->assertNull(YouTube::id($address), $address);
        }

        $user = User::factory()->ready()->create();
        Http::fake(['www.youtube.com/oembed*' => Http::sequence()->push(['title' => 'Hi'])->push('Unauthorized', 401)->pushStatus(500)]);
        $this->actingAs($user)->putJson('/profile/video', ['video' => 'https://youtu.be/dQw4w9WgXcQ'])->assertOk()->assertJsonPath('video.id', 'dQw4w9WgXcQ');
        $this->putJson('/profile/video', ['video' => 'https://youtu.be/aaaaaaaaaaa'])->assertJsonValidationErrorFor('video'); // private on YouTube
        $this->putJson('/profile/video', ['video' => 'https://youtu.be/bbbbbbbbbbb'])->assertOk();                        // YouTube is down: fine
        $this->putJson('/profile/video', ['video' => 'https://vimeo.com/1'])->assertJsonValidationErrorFor('video');
        $this->browser()->get($user->profile_url)->assertSee('data-video="bbbbbbbbbbb"', false);
        $this->browser($user)->putJson('/profile/video', ['video' => ''])->assertOk()->assertJsonPath('video', null);
    }

    public function test_linked_accounts(): void
    {
        foreach ([
            ['github', 'ali-khan', 'https://github.com/ali-khan'],
            ['github', 'https://www.github.com/ali-khan/shop?tab=x', 'https://github.com/ali-khan'],
            ['github', '@ali', 'https://github.com/ali'],
            ['stackoverflow', 'https://stackoverflow.com/users/22656/jon-skeet', 'https://stackoverflow.com/users/22656/jon-skeet'],
            ['linkedin', 'pk.linkedin.com/in/ali-khan-123/', 'https://www.linkedin.com/in/ali-khan-123'],
            ['github', 'https://evil.test/ali', null],
            ['github', 'https://github.com.evil.test/ali', null],
            ['github', 'javascript:alert(1)', null],
            ['github', 'https://github.com/', null],
            ['linkedin', 'https://www.linkedin.com/company/abc', null],
            ['behance', 'ali@example.com', null],
        ] as [$site, $value, $address]) {
            $this->assertSame($address, LinkedAccount::address($site, $value), "{$site}: {$value}");
        }

        $user = User::factory()->ready()->create();
        $this->actingAs($user)->putJson('/profile/links', ['github' => 'ali-khan', 'linkedin' => ''])->assertOk()->assertJsonPath('links', ['github' => 'https://github.com/ali-khan']);
        $this->putJson('/profile/links', ['github' => 'https://evil.test/x'])->assertJsonValidationErrorFor('github');
        $this->browser()->get($user->profile_url)->assertSee('href="https://github.com/ali-khan"', false)->assertSee('We do not check these accounts');
        $this->browser($user)->putJson('/profile/links', ['github' => ''])->assertOk()->assertJsonPath('links', null);
    }

    public function test_a_freelancer_chooses_who_sees_the_profile(): void
    {
        $user = User::factory()->ready()->create(['first_name' => 'Zubaida']);
        $item = $user->freelancerProfile->portfolioItems()->create(['title' => 'Shop']);
        $client = User::factory()->client()->ready()->create();
        $pages = [$user->profile_url, "/freelancers/{$user->slug}/portfolio/{$item->id}"];
        $set = fn (string $visibility) => $this->browser($user)->putJson('/profile/settings', ['visibility' => $visibility, 'project_preference' => 'long'])->assertOk()->assertJsonPath('visibility', $visibility);

        $this->get('/sitemap.xml')->assertSee($user->slug);
        $this->browser($user)->putJson('/profile/settings', ['visibility' => 'nobody', 'project_preference' => 'both'])->assertJsonValidationErrorFor('visibility');

        // Only signed-in people
        $set('members');
        foreach (['/find-talent', '/', '/sitemap.xml'] as $list) {
            $this->browser()->get($list)->assertOk()->assertDontSee($user->slug);
        }
        foreach ($pages as $page) {
            $this->browser()->get($page)->assertRedirect('/login');
            $this->browser($client)->get($page)->assertOk();
        }
        $this->get('/find-talent')->assertSee('Zubaida');
        $this->put("/freelancers/{$user->slug}/save")->assertNoContent();

        // Private: in no list, and closed to everyone but the owner, related clients and admins
        $set('private');
        foreach ($pages as $page) {
            $this->browser()->get($page)->assertNotFound();
            $this->browser($client)->get($page)->assertNotFound();
            $this->browser($user)->get($page)->assertOk();
        }
        $this->browser($client)->get('/find-talent')->assertDontSee('Zubaida');
        $this->get('/saved')->assertOk()->assertDontSee('Zubaida');
        $this->put("/freelancers/{$user->slug}/save")->assertNotFound();
        $this->post("/freelancers/{$user->slug}/invite", ['project' => 1])->assertNotFound();

        $proposal = Proposal::factory()->create(['user_id' => $user->id, 'project_id' => Project::factory()->create(['user_id' => $client->id])->id]);
        $this->browser($client)->get($pages[0])->assertOk()->assertSee('Long-term projects');
        $proposal->forceFill(['status' => Proposal::WITHDRAWN])->save();
        $this->browser($client)->get($pages[0])->assertNotFound();

        $admin = Admin::forceCreate(['name' => 'Boss', 'email' => 'boss@example.com', 'password' => 'secret123', 'role' => 'super', 'is_active' => true]);
        $this->browser()->actingAs($admin, 'admin');
        $this->app['auth']->shouldUse('web'); // as in a real browser: the admin is not signed in as a user
        $this->get($pages[0])->assertOk();
    }

    public function test_what_freelancers_see_about_a_client(): void
    {
        $contract = WorkspaceTest::contract();
        $client = $contract->client;
        $client->clientProfile->update(['industry' => 'Education', 'company_size' => 'Just me']);
        $contract->milestones[0]->forceFill(['status' => Milestone::APPROVED])->save();
        Project::factory()->create(['user_id' => $client->id]);
        $other = Project::factory()->create(['user_id' => $client->id, 'title' => 'Another open one']);
        $time = now('Asia/Karachi')->format('g:i A');

        foreach (["/projects/{$other->slug}", $client->profile_url] as $page) {
            $this->browser()->get($page)->assertOk()->assertSee('3 projects posted')->assertSee('33% hire rate')->assertSee('1 hire')->assertSee('Rs 20,000')
                ->assertSee('Education')->assertSee('Just me')->assertSee('local time')->assertSee('Email address verified')
                ->assertDontSee('Payment')->assertDontSee($client->email)->assertDontSee($client->phone);
        }
        $this->get("/projects/{$other->slug}")->assertSee('data-copy="'.route('projects.show', $other).'"', false);

        $this->assertContains(LocalTime::for('PK', 'Hyderabad'), [$time, now('Asia/Karachi')->format('g:i A')]);
        $this->assertNull(LocalTime::for('US', 'Smallville'), 'The United States has several times');
        $this->assertSame(now('America/New_York')->format('g:i A'), LocalTime::for('US', 'New York'));
        $this->assertNull(LocalTime::for(null, null));
    }

    public function test_find_work_shows_the_filters_in_use_and_the_freelancers_card(): void
    {
        $user = User::factory()->ready()->create();
        Project::factory()->create(['title' => 'Short job', 'duration' => 'under_1_month']);
        Project::factory()->create(['title' => 'Long job', 'duration' => 'over_6_months']);

        $page = $this->browser($user)->get('/find-work?cat=dev&level[]=entry&level[]=expert&q=job')->assertOk()->assertSee($user->full_name)->assertSee('Profile strength');
        $this->assertSame(['Web Dev', 'Entry level', 'Expert'], array_column($page->viewData('active'), 'label'));
        parse_str(parse_url($page->viewData('active')[1]['url'], PHP_URL_QUERY), $rest);
        $this->assertEquals(['cat' => 'dev', 'level' => ['expert'], 'q' => 'job'], $rest, 'One filter less, the others stay');

        foreach (['short' => 'Short job', 'long' => 'Long job'] as $preference => $first) {
            $user->freelancerProfile->update(['project_preference' => $preference]);
            $this->assertSame($first, $this->browser($user)->get('/find-work')->viewData('projects')->first()->title);
        }
        $this->browser()->get('/find-work')->assertOk()->assertSee('Sign up as a freelancer')->assertDontSee('Profile strength');
        $this->browser(User::factory()->client()->ready()->create())->get('/find-work')->assertOk()->assertSee('Looking for someone?');
    }
}
