<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Console\Command;
use Throwable;

/** Run on the server before going live: lists every setting that still needs attention. */
class LaunchCheck extends Command
{
    protected $signature = 'launch:check';

    protected $description = 'Check the settings the live website needs';

    private int $problems = 0;

    public function handle(): int
    {
        $this->components->info('Settings');
        $this->check(app()->isProduction(), 'APP_ENV is production', 'Set APP_ENV=production');
        $this->check(! config('app.debug'), 'APP_DEBUG is off', 'Set APP_DEBUG=false: otherwise errors show code and settings to visitors');
        $this->check((bool) config('app.key'), 'APP_KEY is set', 'Run php artisan key:generate');
        $url = (string) config('app.url');
        $this->check(str_starts_with($url, 'https://') && ! str_contains($url, 'localhost'), "APP_URL is {$url}", 'Set APP_URL to the real address, starting with https://');
        $this->check((bool) config('session.secure'), 'Session cookies need HTTPS', 'Set SESSION_SECURE_COOKIE=true');

        $this->components->info('Email');
        $mailer = (string) config('mail.default');
        $this->check(! in_array($mailer, ['log', 'array'], true), "Emails go out through {$mailer}", 'Set MAIL_MAILER=smtp and the MAIL_HOST, MAIL_PORT, MAIL_USERNAME and MAIL_PASSWORD of your mail server. Without it nobody gets sign-up codes');
        $from = (string) config('mail.from.address');
        $this->check(filled($from) && ! str_ends_with($from, '@example.com'), "Emails are sent from {$from}", 'Set MAIL_FROM_ADDRESS to an address on your domain');
        $this->advise(config('queue.default') === 'database', 'Emails are sent in the background', 'Optional: set QUEUE_CONNECTION=database so pages do not wait for the mail server (the cron job sends them)');

        $this->components->info('Services');
        $this->advise(filled(config('services.google.client_id')), 'Google sign-in is set up', 'Optional: set GOOGLE_CLIENT_ID to show "Continue with Google"');
        $this->advise(config('broadcasting.default') === 'pusher' && filled(config('broadcasting.connections.pusher.key')), 'Chat is live through Pusher', 'Optional: set the PUSHER_ keys and BROADCAST_CONNECTION=pusher. Without them an open chat checks for new messages every 5 seconds');

        $this->components->info('Server');
        $this->check(file_exists(public_path('storage')), 'public/storage link exists', 'Run php artisan storage:link (profile photos and logos need it)');
        foreach ([storage_path(), base_path('bootstrap/cache')] as $dir) {
            $this->check(is_writable($dir), str_replace(base_path().DIRECTORY_SEPARATOR, '', $dir).' is writable', "Let the web server write to {$dir}");
        }
        $upload = $this->bytes((string) ini_get('upload_max_filesize'));
        $post = $this->bytes((string) ini_get('post_max_size'));
        $this->advise($upload >= 25 * 1024 ** 2 && $post >= 32 * 1024 ** 2, 'PHP upload limits: '.ini_get('upload_max_filesize').' a file, '.ini_get('post_max_size').' a form',
            'Set upload_max_filesize = 25M and post_max_size = 32M in php.ini (this shows the command-line PHP; check the web server too)');
        $this->advise(app()->configurationIsCached(), 'Settings are cached', 'After every change run php artisan optimize');

        $this->components->info('Database');
        try {
            $migrator = app('migrator');
            $files = $migrator->getMigrationFiles([database_path('migrations')]);
            $pending = $migrator->repositoryExists() ? array_diff(array_keys($files), $migrator->getRepository()->getRan()) : array_keys($files);
            $this->check($pending === [], 'All tables are up to date', 'Run php artisan migrate --force ('.count($pending).' waiting)');
            $this->check(Admin::where('role', 'super_admin')->where('is_active', true)->exists(), 'A super admin exists', 'Run php artisan admin:create "Your Name" you@example.com');
            $this->advise(Admin::where('role', 'super_admin')->where('is_active', true)->where('two_factor', false)->doesntExist(), 'Every super admin gets a code by email at login', 'Turn on two-step verification in the admin panel under “My account”');
            $db = config('database.connections.'.config('database.default'));
            $this->check(filled($db['password'] ?? null), 'The database has a password', 'Set a strong password for the database user (DB_PASSWORD)');
            $this->advise(($db['username'] ?? null) !== 'root', 'The website has its own database user', 'Give the website its own MySQL user with rights on this database only, instead of root');
            $this->check(! User::where('email', 'like', '%@demo.test')->exists(), 'No sample accounts', 'Delete the @demo.test accounts: their password is public');
        } catch (Throwable $e) {
            $this->check(false, 'Database', 'Cannot connect: check the DB_ settings ('.$e->getMessage().')');
        }

        $this->newLine();
        $this->line('Also add the cron line from routes/console.php, so emails and the daily clean-up run.');
        if ($this->problems) {
            $this->components->error("{$this->problems} ".str('thing')->plural($this->problems).' to fix before going live.');

            return self::FAILURE;
        }
        $this->components->success('Ready to go live.');

        return self::SUCCESS;
    }

    private function check(bool $ok, string $done, string $fix): void
    {
        $this->components->twoColumnDetail($ok ? $done : $fix, $ok ? '<fg=green;options=bold>OK</>' : '<fg=red;options=bold>FIX</>');
        $this->problems += $ok ? 0 : 1;
    }

    /** Good to have, not required. */
    private function advise(bool $ok, string $done, string $tip): void
    {
        $this->components->twoColumnDetail($ok ? $done : $tip, $ok ? '<fg=green;options=bold>OK</>' : '<fg=yellow;options=bold>TIP</>');
    }

    private function bytes(string $value): int
    {
        $number = (int) $value;

        return match (strtoupper(substr(trim($value), -1))) {
            'G' => $number * 1024 ** 3,
            'M' => $number * 1024 ** 2,
            'K' => $number * 1024,
            default => $number,
        };
    }
}
