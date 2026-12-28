<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminActivity;
use App\Models\Project;
use App\Models\User;
use App\Support\Site;
use App\Support\Theme;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Website settings, SEO and custom code in the admin panel, and what they change on the website. */
class SiteSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function admin(string $role = 'super_admin'): static
    {
        $admin = Admin::firstOrCreate(['email' => "{$role}@example.com"], ['name' => 'Admin', 'password' => 'admin-pass-1', 'role' => $role]);

        return $this->browser()->actingAs($admin, 'admin');
    }

    /** What the form of a group sends when nothing is changed, with the changes. */
    private function form(string $group, array $changes = []): array
    {
        $fields = array_filter(app(Site::class)->fields($group), fn ($field) => $field[0] !== 'image');

        return $changes + array_map(fn ($field) => is_bool($field[2]) ? (string) (int) $field[2] : $field[2], $fields);
    }

    public function test_only_super_admins_change_the_website(): void
    {
        $pages = ['/admin/settings', '/admin/settings/branding', '/admin/settings/home', '/admin/settings/pages', '/admin/settings/marketplace', '/admin/seo', '/admin/code'];
        $this->admin();
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
        $this->get('/admin/settings/nothing')->assertNotFound();
        $this->admin('moderator');
        foreach ($pages as $page) {
            $this->get($page)->assertForbidden();
        }
        $this->put('/admin/settings/general', $this->form('general', ['name' => 'Hacked']))->assertForbidden();
        $this->put('/admin/code', ['code_js' => 'alert(1)', 'password' => 'admin-pass-1'])->assertForbidden();
        $this->assertSame(0, DB::table('site_settings')->count());
    }

    public function test_name_contact_details_and_notice_bar(): void
    {
        $this->admin()->put('/admin/settings/general', $this->form('general'))->assertSessionHas('status');
        $this->assertSame(0, DB::table('site_settings')->count(), 'Only what differs from the original is saved');

        $this->put('/admin/settings/general', $this->form('general', [
            'name' => 'Hunar Bazar', 'facebook' => '', 'linkedin' => 'linkedin.com/company/hunar', 'notice_on' => '1', 'notice_text' => 'Closed on Friday', 'notice_link' => '/faq', 'notice_label' => 'Read more',
        ]))->assertSessionHasNoErrors();
        $this->browser()->get('/')->assertOk()->assertSee('Hunar Bazar Freelancing')->assertSee('Closed on Friday')->assertSee('https://linkedin.com/company/hunar')->assertDontSee('facebook.com/iwork4sindh');
        $this->assertSame('Hunar Bazar Freelancing', config('mail.from.name'));
        $this->assertTrue(AdminActivity::where('action', 'settings.updated')->exists());

        $this->admin()->put('/admin/settings/general', $this->form('general', ['name' => '', 'contact_email' => 'no-email', 'notice_link' => 'javascript:alert(1)']))->assertSessionHasErrors(['name', 'contact_email', 'notice_link']);
        $this->delete('/admin/settings/general')->assertSessionHas('status');
        $this->assertSame(0, DB::table('site_settings')->count());
        $this->browser()->get('/')->assertDontSee('Hunar Bazar')->assertDontSee('Closed on Friday');
    }

    public function test_logo_colours_and_fonts(): void
    {
        $this->admin()->put('/admin/settings/branding', $this->form('branding', ['color_primary' => '#FFEE00']))->assertSessionHasErrors('color_primary');
        $this->put('/admin/settings/branding', $this->form('branding', ['font_body' => 'Comic Sans']))->assertSessionHasErrors('font_body');
        $this->put('/admin/settings/branding', $this->form('branding', [
            'color_primary' => '#7a2e8e', 'font_body' => 'Poppins', 'corners' => 'square', 'logo' => UploadedFile::fake()->image('logo.png', 600, 140),
        ]))->assertSessionHasNoErrors();
        $logo = site('logo');
        Storage::disk('public')->assertExists($logo);
        $this->browser()->get('/find-work')->assertOk()->assertSee('--primary-500: #7A2E8E;', false)->assertSee('family=Poppins', false)->assertSee('--r-md: 4px;', false)->assertSee(basename($logo));
        $this->admin()->get('/admin')->assertOk()->assertDontSee('--primary-500: #7A2E8E;', false);

        // A form without a new picture keeps the logo; the tick takes it away
        $this->put('/admin/settings/branding', $this->form('branding', ['color_primary' => '#7A2E8E']));
        $this->assertSame($logo, site('logo'));
        $this->put('/admin/settings/branding', $this->form('branding', ['remove_logo' => '1']));
        Storage::disk('public')->assertMissing($logo);
        $this->assertSame(0, DB::table('site_settings')->count());
    }

    public function test_dark_mode_for_freelancers_and_clients(): void
    {
        $dark = '<html lang="en" data-theme="dark">';
        foreach ([User::factory()->ready()->create(), User::factory()->client()->ready()->create()] as $user) {
            $this->browser()->actingAs($user)->get('/dashboard')->assertOk()->assertSee('data-theme-toggle="site_theme"', false)->assertSee('css/dark.css', false)->assertDontSee($dark, false);
            foreach (['/dashboard', '/find-work', '/find-talent', '/settings', '/', '/faq'] as $page) {
                $this->browser()->actingAs($user)->withUnencryptedCookie('site_theme', 'dark')->get($page)->assertOk()->assertSee($dark, false);
            }
            $this->browser()->actingAs($user)->withUnencryptedCookie('site_theme', '"><script>')->get('/dashboard')->assertOk()->assertDontSee('<html lang="en" data-theme', false);
        }
        // Visitors have no button, so an old choice of someone who logged out is not used for them
        $this->browser()->withUnencryptedCookie('site_theme', 'dark')->get('/')->assertOk()->assertDontSee('data-theme', false)->assertDontSee('css/dark.css', false);
    }

    public function test_dark_mode_keeps_the_chosen_colours_readable(): void
    {
        $this->assertStringNotContainsString('data-theme', Theme::css(), 'The original colours have their dark shades in dark.css');
        foreach (['#7A2E8E', '#0B1F3A', '#111111', '#C2410C', '#0F766E'] as $color) {
            app(Site::class)->save(['color_primary' => $color, 'color_accent' => $color]);
            preg_match('/data-theme="dark"\] body \{(.+?)\}/', Theme::css(), $dark);
            preg_match_all('/--([a-z0-9-]+): (#[0-9A-F]{6});/', $dark[1], $found);
            $shade = array_combine($found[1], $found[2]);
            foreach (['primary-500', 'primary-600', 'green-500', 'green-700'] as $text) {
                $this->assertLessThan(3.5, Theme::contrastWithWhite($shade[$text]), "{$color}: {$text} is text on a dark card, so it must be light");
            }
            foreach (['fill', 'fill-deep', 'fill-green', 'primary-900'] as $shape) {
                $this->assertGreaterThan(4.4, Theme::contrastWithWhite($shade[$shape]), "{$color}: {$shape} carries white text");
            }
        }
    }

    public function test_texts_questions_and_sections(): void
    {
        $faq = [['q' => 'Is it free?', 'a' => '<p>Yes.</p><script>alert(1)</script>'], ['q' => 'Is it safe?', 'a' => '<p>Yes, too.</p>']];
        $this->admin()->put('/admin/settings/pages', $this->form('pages', ['faq' => $faq, 'terms' => '<h2>Rule one</h2><p>Be kind to everyone.</p>']))->assertSessionHasNoErrors();
        $this->browser()->get('/faq')->assertOk()->assertSee('Is it safe?')->assertDontSee('alert(1)', false)->assertDontSee('How do I apply for a job?');
        $this->get('/terms')->assertOk()->assertSee('Rule one')->assertSee('Be kind to everyone.');
        $this->get('/privacy')->assertOk()->assertDontSee('Rule one');
        $this->admin()->put('/admin/settings/pages', $this->form('pages', ['faq' => [['q' => 'No answer', 'a' => '']]]))->assertSessionHasErrors('faq.0.a');

        $this->put('/admin/settings/home', $this->form('home', ['hero_title' => 'Work from Sukkur.', 'home_faq' => '0']))->assertSessionHasNoErrors();
        $this->browser()->get('/')->assertSee('Work from Sukkur.')->assertDontSee('Does it cost anything to join?');
    }

    public function test_marketplace_settings_reach_the_code_that_uses_them(): void
    {
        $this->admin()->put('/admin/settings/marketplace', $this->form('marketplace', ['rate_usd' => '300', 'chat_days' => '45']))->assertSessionHasNoErrors();
        $this->assertEquals([300, 45], [config('marketplace.currencies.USD.pkr'), config('marketplace.chat_keep_days')]);
        $this->put('/admin/settings/marketplace', $this->form('marketplace', ['rate_usd' => '0']))->assertSessionHasErrors('rate_usd');
        config(['marketplace.currencies.USD.pkr' => 1]); // as an old "php artisan optimize" would leave it
        app(Site::class)->apply();
        $this->assertEquals(300, config('marketplace.currencies.USD.pkr'));
    }

    public function test_titles_and_descriptions_of_pages(): void
    {
        $sana = User::factory()->ready()->create(['first_name' => 'Sana', 'last_name' => 'Rind', 'city' => 'Larkana', 'country_code' => 'PK']);
        $project = Project::factory()->create(['title' => 'Paint a mural']);
        $this->admin()->put('/admin/seo', ['seo_index' => '1', 'seo_ending' => 'Hunar', 'google_verification' => '<meta name="google-site-verification" content="abc123" />',
            'pages' => ['find-work' => ['title' => 'Jobs for freelancers', 'description' => 'All open projects.', 'index' => '1'], 'faq' => ['title' => '', 'description' => '', 'index' => '0']],
            'templates' => ['freelancers-show' => ['title' => 'Hire {name} in {location}', 'description' => '{about}', 'index' => '1']],
        ])->assertSessionHasNoErrors();

        $this->browser()->get('/find-work')->assertSee('<title>Jobs for freelancers | Hunar</title>', false)->assertSee('content="All open projects."', false)->assertSee('content="abc123"', false);
        $this->get($sana->profile_url)->assertSee('<title>Hire '.e($sana->full_name).' in Larkana, Pakistan | Hunar</title>', false);
        $this->get("/projects/{$project->slug}")->assertSee('<title>Paint a mural | Hunar</title>', false);
        $this->get('/faq')->assertSee('<title>FAQ | Hunar</title>', false)->assertSee('noindex', false);
        $this->get('/contact')->assertDontSee('noindex', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/find-work')->assertDontSee('/faq')->assertDontSee('/services<', false);

        $this->admin()->put('/admin/seo', ['seo_index' => '0', 'robots_extra' => 'Disallow: /secret']);
        $this->browser()->get('/find-work')->assertSee('noindex', false)->assertSee('<title>Find Work | iWork4Sindh Freelancing</title>', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /secret');
        $this->admin()->put('/admin/seo', ['seo_index' => '1', 'google_analytics' => '"><script>'])->assertSessionHasErrors('google_analytics');
    }

    public function test_custom_code(): void
    {
        $code = ['code_on' => '1', 'code_css' => 'h1 { color: red; }', 'code_js' => 'window.hello = 1;', 'code_head' => '<meta name="my-tag" content="1">', 'code_body' => ''];
        $this->admin()->put('/admin/code', $code + ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->put('/admin/code', ['code_js' => '<script>x</script>'] + $code + ['password' => 'admin-pass-1'])->assertSessionHasErrors('code_js');
        $this->browser()->get('/')->assertDontSee('my-tag', false);

        $this->admin()->put('/admin/code', $code + ['password' => 'admin-pass-1'])->assertRedirect('/admin/code')->assertSessionHasNoErrors();
        [$css] = array_values(preg_grep('/\.css$/', Storage::disk('public')->files('site')));
        $this->assertSame('h1 { color: red; }', Storage::disk('public')->get($css));
        $this->browser()->get('/find-work')->assertSee('my-tag', false)->assertSee(basename($css), false);
        $this->admin()->get('/admin/code')->assertOk()->assertSee('window.hello = 1;')->assertDontSee('<meta name="my-tag"', false)->assertDontSee(basename($css), false);

        // The version before stays at hand; switched off, nothing of it loads
        $this->put('/admin/code', ['code_js' => 'window.hello = 2;'] + $code + ['password' => 'admin-pass-1']);
        $this->get('/admin/code?previous=1')->assertOk()->assertSee('window.hello = 1;')->assertDontSee('window.hello = 2;');
        $this->assertCount(2, Storage::disk('public')->files('site'), 'Files of older versions are deleted');
        $this->put('/admin/code', ['code_on' => '0'] + $code + ['password' => 'admin-pass-1']);
        $this->browser()->get('/')->assertDontSee('my-tag', false)->assertDontSee('site/custom-', false);
    }

    public function test_services_have_a_page_of_their_own_only_when_switched_on(): void
    {
        $this->browser()->get('/services?q=logo')->assertRedirect('/find-talent?q=logo');
        $this->get('/find-talent')->assertOk()->assertDontSee(route('services').'"', false);
        app(Site::class)->save(['services_page' => true]);
        $this->get('/services')->assertOk();
        $this->get('/find-talent')->assertSee(route('services').'"', false);
        $this->get('/sitemap.xml')->assertSee('/services');
    }
}
