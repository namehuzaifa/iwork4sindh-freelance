<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('admin:create {name} {email} {--role=super_admin : super_admin or moderator} {--reset : a new password for an admin who cannot log in, without the email code}')]
#[Description('Create an admin account and print its password once')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        if ($this->option('reset') && $admin = Admin::where('email', Str::lower($this->argument('email')))->first()) {
            return $this->reset($admin);
        }
        $data = ['name' => $this->argument('name'), 'email' => Str::lower($this->argument('email')), 'role' => $this->option('role')];
        $validator = Validator::make($data, [
            'name' => ['required', 'max:120'],
            'email' => ['required', 'email', 'unique:admins'],
            'role' => ['in:'.implode(',', array_keys(Admin::ROLES))],
        ]);
        if ($validator->fails()) {
            collect($validator->errors()->all())->each(fn ($message) => $this->error($message));

            return self::FAILURE;
        }

        $password = Str::password(16, symbols: false);
        Admin::create($data + ['password' => $password]);

        $this->info("Admin created. Log in at /admin/login with {$data['email']}");
        $this->line("Password: {$password}");
        $this->line('It is not stored anywhere in readable form. Change it under “My account” after logging in.');

        return self::SUCCESS;
    }

    private function reset(Admin $admin): int
    {
        $password = Str::password(16, symbols: false);
        $admin->forceFill(['password' => $password, 'two_factor' => false, 'is_active' => true])->save();
        $this->info("New password for {$admin->email}: {$password}");
        $this->line('Two-step verification is off. Turn it on again under “My account”.');

        return self::SUCCESS;
    }
}
