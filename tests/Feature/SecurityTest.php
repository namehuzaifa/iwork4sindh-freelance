<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\Admin;
use App\Models\AdminActivity;
use App\Models\Contract;
use App\Models\ContractFile;
use App\Models\Conversation;
use App\Models\Project;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Rules\SafeFile;
use App\Support\FileRules;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Files;
use Tests\TestCase;

/** Attacks that must not work: harmful uploads, SQL in forms and addresses, scripts in pages, guessing the admin login. */
class SecurityTest extends TestCase
{
    private function mistake(UploadedFile $file): ?string
    {
        return Validator::make(['file' => $file], ['file' => FileRules::file()], ['file.extensions' => 'type'])->errors()->first('file') ?: null;
    }

    public function test_normal_files_are_accepted(): void
    {
        foreach (['brief.pdf', 'Photo.JPG', 'shot.png', 'logo.webp', 'notes.txt', 'list.csv', 'site.zip', 'offer.docx', 'prices.xlsx', 'www.example.com.pdf', 'منصوبہ.pdf'] as $name) {
            $this->assertNull($this->mistake(Files::make($name)), $name);
        }
        $this->assertNull($this->mistake(Files::with('photo.jpg', Files::picture('webp'))), 'Chat apps save WebP pictures as .jpg');
        $this->assertNull($this->mistake(Files::with('old.doc', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 600))));
        $this->assertNull($this->mistake(Files::with('unicode.txt', "\xFF\xFE".mb_convert_encoding('Salam دوست', 'UTF-16LE'))));
        $this->assertNull($this->mistake(Files::with('code.txt', 'Add this to the page: <script>track()</script>')));
    }

    public function test_harmful_files_are_refused(): void
    {
        $php = '<?php system($_GET["c"]);';
        $office = ['[Content_Types].xml' => '<Types/>', 'word/document.xml' => '<w/>'];
        $bad = [
            // The type is not accepted at all
            'shell.php' => $php, 'shell.phtml' => $php, 'page.html' => '<h1>Hi</h1>', 'logo.svg' => '<svg onload="alert(1)"/>', '.htaccess' => 'AddType application/x-httpd-php .jpg', 'setup.exe' => 'MZ',
            // The name says one thing, the content another
            'photo.jpg' => $php, 'photo.png' => '<html><script>alert(1)</script></html>', 'brief.pdf' => "MZ\x90\0\x03", 'notes.txt' => $php, 'list.csv' => "a,b\n{$php}",
            'run.txt' => "#!/bin/sh\nrm -rf /", 'page.txt' => '<script>alert(1)</script>', 'data.txt' => "\x7FELF\0\0", 'offer.docx' => $php, 'offer.doc' => '{\rtf1 test}', 'site.zip' => 'Rar!', 'empty.pdf' => '',
            // A real picture or PDF with code behind it
            'holiday.jpg' => Files::picture('jpg').$php, 'form.pdf' => "%PDF-1.4\n{$php}", 'start.pdf' => "%PDF-1.4\n<</S /Launch /Win<</F(cmd.exe)>>>>",
            // A program in the middle of the name
            'invoice.php.jpg' => Files::picture('jpg'), 'cv.exe.pdf' => '%PDF-1.4',
            // Macros and programs inside
            'macro.docx' => Files::zip($office + ['word/vbaProject.bin' => 'x']), 'macro.xls' => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1_\0V\0B\0A\0_\0P\0R\0O\0J\0E\0C\0T\0", 'secret.docx' => "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1",
            'virus.zip' => Files::zip(['brief/readme.txt' => 'x', 'brief/setup.EXE' => 'MZ']), 'trick.zip' => Files::zip(['brief.pdf.bat' => 'x']), 'slip.zip' => Files::zip(['../../index.php' => 'x']), 'other.docx' => Files::zip(['a.txt' => 'x']),
        ];
        foreach ($bad as $name => $content) {
            $this->assertNotNull($this->mistake(Files::with($name, $content)), "{$name} was accepted");
        }
        $this->assertStringContainsString('setup.EXE', $this->mistake(Files::with('virus.zip', $bad['virus.zip'])), 'Says what to take out');

        // A "ZIP bomb": its list says that a few bytes unpack to 4 GB
        $bomb = Files::zip(['zeros.txt' => str_repeat('0', 1000)]);
        $bomb = substr_replace($bomb, "\xFF\xFF\xFF\xFF", strpos($bomb, "PK\x01\x02") + 24, 4);
        $this->assertStringContainsString('too large', $this->mistake(Files::with('bomb.zip', $bomb)));
    }

    public function test_every_upload_form_looks_inside_the_file(): void
    {
        Storage::fake('local');
        $contract = WorkspaceTest::contract();
        $bad = fn () => Files::with('photo.jpg', '<?php phpinfo();');
        $chat = $contract->conversation ?? Conversation::sole();
        $milestone = $contract->milestones->first();

        $this->browser($contract->freelancer)->post("/workspace/{$contract->id}/files", ['files' => [$bad()]])->assertSessionHasErrorsIn('files', 'files.0');
        $this->post("/workspace/{$contract->id}/milestones/{$milestone->id}/submit", ['note' => 'Here is the finished work.', 'files' => [$bad()]])->assertSessionHasErrorsIn('submit', 'files.0');
        $this->post("/workspace/{$contract->id}/report", ['reason' => 'other', 'details' => str_repeat('Something is wrong here. ', 3), 'files' => [$bad()]])->assertSessionHasErrorsIn('report', 'files.0');
        $this->postJson("/messages/{$chat->id}", ['file' => $bad()])->assertJsonValidationErrorFor('file');
        $this->postJson('/profile/items/certifications', ['name' => 'PHP', 'issuer' => 'Me', 'file' => $bad()])->assertJsonValidationErrorFor('file');
        $this->postJson('/profile/photo', ['photo' => $bad()])->assertJsonValidationErrorFor('photo');
        $this->assertSame([], Storage::disk('local')->allFiles());

        // Every other form gets its rules from FileRules
        $this->assertContainsOnlyInstancesOf(SafeFile::class, array_filter(FileRules::rules()['files.*'], 'is_object'));
        $this->assertNotEmpty(array_filter(FileRules::rules()['files.*'], 'is_object'));
    }

    public function test_a_saved_file_cannot_run_on_the_server(): void
    {
        Storage::fake('local');
        $contract = WorkspaceTest::contract();
        $this->browser($contract->client)->post("/workspace/{$contract->id}/files", ['files' => [Files::with("brief \u{202E}fdp.txt", 'Hello <b>there</b>')]])->assertSessionHasNoErrors();
        $file = ContractFile::sole();
        $this->assertMatchesRegularExpression('#^contract-files/[A-Za-z0-9]{40}\.txt$#', $file->path, 'A random name, and an ending from our own list');
        $this->assertSame('brief fdp.txt', $file->name, 'Without the character that turns text around');
        $this->assertStringContainsString('php', (string) file_get_contents(storage_path('app/public/.htaccess')));
        $this->assertFileExists(storage_path('app/private/.htaccess'));
    }

    /** Everything a visitor can type into an address: filters, sorting, pages, search. */
    public static function addresses(): array
    {
        return [
            'website' => [false, ['/find-work', '/find-talent', '/services', '/search'], ['q', 'cat', 'country', 'budget', 'budget[]', 'rate', 'rate[]', 'level[]', 'type[]', 'size[]', 'duration[]', 'rating', 'price[]', 'days', 'sort', 'page', 'available']],
            'admin panel' => [true, ['/users', '/freelancers', '/clients', '/projects', '/bids', '/contracts', '/earnings', '/payments', '/services', '/reports', '/reviews', '/skills', '/messages', '/activity', '/search'], ['q', 'status', 'role', 'country', 'sort', 'from', 'to', 'by', 'tab', 'type', 'action', 'view', 'page', 'period']],
        ];
    }

    #[DataProvider('addresses')]
    public function test_sql_in_an_address_does_nothing(bool $admin, array $pages, array $fields): void
    {
        $project = Project::factory()->skills(['PHP'])->create(['title' => 'Secret garden website']);
        User::factory()->ready()->create();
        if ($admin) {
            $this->actingAs(Admin::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'admin-pass-1', 'role' => 'super_admin']), 'admin');
        }
        $attacks = ["' OR '1'='1", '1; DROP TABLE users; -- ', "') UNION SELECT password FROM users -- ", "\\' OR SLEEP(5) #"];
        $people = User::count();
        $opened = 0;
        foreach ($pages as $page) {
            $page = ($admin ? '/admin' : '').$page;
            if ($this->get($page)->status() === 404) {
                continue; // switched off in the settings
            }
            foreach ($attacks as $attack) {
                // All fields at once, then as a list where a text is expected
                $query = collect($fields)->map(fn ($field) => str_replace('[]', '[0]', $field).'='.rawurlencode($attack))->implode('&');
                $response = $this->get("{$page}?{$query}");
                $this->assertContains($response->status(), [200, 302], "{$page} with {$attack}: ".substr((string) $response->exception?->getMessage(), 0, 300));
                $this->assertStringNotContainsString('SQLSTATE', (string) $response->getContent());
                $opened++;
            }
            $list = collect($fields)->map(fn ($field) => rtrim($field, '[]').'[x][]=1')->unique()->implode('&');
            $response = $this->get("{$page}?{$list}");
            $this->assertContains($response->status(), [200, 302], "{$page} with lists: ".substr((string) $response->exception?->getMessage(), 0, 300));
        }
        $this->assertGreaterThan(8, $opened);
        $this->assertSame($people, User::count());
        $this->assertModelExists($project);
    }

    public function test_a_list_in_an_address_opens_the_page_and_filters_of_several_choices_still_work(): void
    {
        $user = User::factory()->ready()->create();
        foreach (['/dashboard', '/proposals', '/settings', '/notifications', '/saved', '/workspace', '/contact', '/signup'] as $page) {
            $this->assertContains($this->browser($user)->get("{$page}?tab[]=1&q[x][]=1&role[]=client&page[]=2")->status(), [200, 302, 404], $page);
        }
        foreach (['/find-work' => 'budget', '/find-talent' => 'level', '/services' => 'price'] as $page => $field) {
            $response = $this->get("{$page}?{$field}[]=expert&{$field}[]=under-100&{$field}[]=under-25");
            if ($response->status() === 200) {
                $this->assertNotEmpty($response->viewData('filters')[$field], $page);
            }
        }
        $this->postJson('/signup', ['email' => ['x']])->assertStatus(302);
        $this->put('/settings/account', [])->assertRedirect();
        $this->post('/settings/email', ['email' => ['x']])->assertSessionHasErrorsIn('email', 'email');
    }

    public function test_sql_in_forms_does_nothing(): void
    {
        $user = User::factory()->ready()->create(['password' => 'secret-pass-1']);
        foreach (["{$user->email}' -- ", "' OR 1=1 -- ", "admin'/*"] as $attack) {
            $this->post('/login', ['login' => $attack, 'password' => "' OR '1'='1"])->assertSessionHasErrors('login');
            $this->post('/admin/login', ['email' => $attack, 'password' => "' OR '1'='1"])->assertSessionHasErrors('email');
        }
        $this->assertGuest();
        $this->assertGuest('admin');

        // Saved exactly as typed, as text
        $name = "Robert'); DROP TABLE users;--";
        $this->actingAs($user)->put('/settings/account', ['first_name' => $name, 'last_name' => 'Tables', 'phone_country' => 'PK', 'phone' => '03001234567', 'country_code' => 'PK', 'city' => 'Karachi'])->assertSessionHasNoErrors();
        $this->assertSame($name, $user->fresh()->first_name);
        $this->assertFalse((bool) DB::connection()->getPdo()->getAttribute(PDO::ATTR_EMULATE_PREPARES), 'MySQL gets the query and what people typed apart from each other');
    }

    public function test_pages_tell_browsers_which_scripts_may_run(): void
    {
        $page = $this->get('/login')->assertOk();
        $policy = $page->headers->get('Content-Security-Policy');
        preg_match("/'nonce-([A-Za-z0-9]{24})'/", $policy, $nonce);
        $this->assertStringContainsString("object-src 'none'", $policy);
        $this->assertStringNotContainsString("'unsafe-inline'", $policy);
        $this->assertStringContainsString("'sha256-".base64_encode(hash('sha256', 'return false', true))."'", $policy);
        preg_match_all('/<script(?![^>]*(?:src=|application\/json))[^>]*>/', $page->getContent(), $inline);
        $this->assertNotEmpty($inline[0]);
        foreach ($inline[0] as $tag) {
            $this->assertSame("<script nonce=\"{$nonce[1]}\">", $tag, 'An inline script without the nonce does not run');
        }

        // No view may add an inline script without it
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $view) {
            if ($view->isFile() && ! str_contains($view->getPathname(), 'settings'.DIRECTORY_SEPARATOR.'code.blade')) {
                $this->assertDoesNotMatchRegularExpression('/<script>|\son(click|load|error|change|input)="/', (string) file_get_contents($view->getPathname()), $view->getFilename());
            }
        }

        // The owner's own code may load scripts from other websites, but not in the admin panel
        config(['services.google.client_id' => 'x.apps.googleusercontent.com']);
        $this->assertStringContainsString('https://accounts.google.com', $this->get('/login')->headers->get('Content-Security-Policy'));
        app(Site::class)->save(['code_js' => 'console.log(1)', 'code_on' => true]);
        $this->assertStringNotContainsString('script-src', $this->get('/login')->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('script-src', $this->get('/admin/login')->headers->get('Content-Security-Policy'));
    }

    public function test_a_password_email_never_links_to_a_made_up_address(): void
    {
        $link = function (string $host) {
            URL::useOrigin(null);
            $this->app->instance('request', Request::create("https://{$host}/forgot-password"));
            URL::setRequest($this->app['request']);
            (fn () => $this->linksToThisSite())->call(new AppServiceProvider($this->app));

            return route('password.reset', ['token' => 'abc']);
        };
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.url' => 'https://freelance.example.com']);
        $this->assertStringStartsWith('https://freelance.example.com/', $link('evil.test'));
        $this->assertStringStartsWith('https://freelance.example.com/', $link('freelance.example.com'));
        config(['app.url' => 'http://localhost']);
        $this->assertStringStartsWith('https://real.example.com/', $link('real.example.com'), 'Without a correct APP_URL links stay as they were');
        URL::useOrigin(null);
        $this->app->detectEnvironment(fn () => 'testing');
    }

    public function test_admins_can_ask_for_a_code_at_login(): void
    {
        Mail::fake();
        $admin = Admin::create(['name' => 'Sara', 'email' => 'sara@example.com', 'password' => 'admin-pass-1', 'role' => 'super_admin']);
        $code = fn () => Mail::sent(OtpMail::class)->last()->code;
        $enter = fn (string $password = 'admin-pass-1') => $this->post('/admin/login', ['email' => $admin->email, 'password' => $password]);

        // Turning it on takes the password and a code, so it never locks out someone whose email does not work
        $enter()->assertRedirect('/admin');
        $this->post('/admin/account/two-step', ['password' => 'wrong'])->assertSessionHasErrorsIn('twoStep', 'password');
        $this->from('/admin/account')->post('/admin/account/two-step', ['password' => 'admin-pass-1'])->assertRedirect('/admin/account');
        $this->get('/admin/account')->assertSee('6-digit code from the email');
        $this->assertStringContainsString('Hello Sara', Mail::sent(OtpMail::class)->last()->render());
        $this->post('/admin/account/two-step/confirm', ['code' => $code() === '000000' ? '111111' : '000000'])->assertSessionHasErrorsIn('twoStep', 'code');
        $this->assertFalse($admin->fresh()->two_factor);
        $this->post('/admin/account/two-step/confirm', ['code' => $code()])->assertSessionHasNoErrors();
        $this->assertTrue($admin->fresh()->two_factor);
        $this->post('/admin/logout');

        // The password alone no longer opens the panel
        $enter()->assertRedirect('/admin/login/code');
        $this->assertGuest('admin');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login/code')->assertOk()->assertSee('sara@example.com');
        $this->post('/admin/login/code', ['code' => ['1']])->assertSessionHasErrors('code');
        $right = $code();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login/code', ['code' => $right === '123456' ? '654321' : '123456'])->assertSessionHasErrors('code');
        }
        $this->post('/admin/login/code', ['code' => $right])->assertSessionHasErrors('code');
        $this->assertGuest('admin');

        $this->travel(1)->minutes();
        $this->post('/admin/login/code/resend')->assertSessionHas('status');
        $this->post('/admin/login/code', ['code' => $code()])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin->fresh(), 'admin');
        $this->post('/admin/logout');

        // A colleague, or the server, lets someone back in
        $this->artisan('admin:create', ['name' => 'Sara', 'email' => $admin->email, '--reset' => true])->expectsOutputToContain('New password for sara@example.com')->assertSuccessful();
        $this->assertFalse($admin->fresh()->two_factor);
        $enter('wrong')->assertSessionHasErrors('email');
        $this->assertSame(1, AdminActivity::where('action', 'login_failed')->count());
        $this->browser()->get('/admin/login/code')->assertRedirect('/admin/login');
    }

    public function test_guessing_an_admin_password_from_many_addresses_stops(): void
    {
        $admin = Admin::create(['name' => 'Sara', 'email' => 'sara@example.com', 'password' => 'admin-pass-1', 'role' => 'super_admin']);
        for ($i = 1; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])->post('/admin/login', ['email' => $admin->email, 'password' => 'admin-pass-1'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_other_peoples_records_stay_closed(): void
    {
        Storage::fake('local');
        $contract = WorkspaceTest::contract();
        $this->browser($contract->client)->post("/workspace/{$contract->id}/files", ['files' => [Files::make('brief.pdf')]]);
        $file = ContractFile::sole();
        $milestone = $contract->milestones->first()->id;
        foreach ([User::factory()->client()->ready()->create(), User::factory()->ready()->create()] as $stranger) {
            $this->browser($stranger);
            $this->get("/workspace/{$contract->id}")->assertNotFound();
            $this->get("/workspace-files/{$file->id}?view=1")->assertNotFound();
            $this->get('/messages/'.Conversation::sole()->id)->assertNotFound();
            $this->post("/workspace/{$contract->id}/end", ['rating' => 5])->assertNotFound();
            $this->post("/workspace/{$contract->id}/milestones/{$milestone}/".($stranger->isClient() ? 'approve' : 'submit'), ['note' => 'This is the finished work.'])->assertNotFound();
        }
        $this->assertSame(Contract::ACTIVE, $contract->fresh()->status);
    }
}
