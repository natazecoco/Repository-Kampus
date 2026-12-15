<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class ProvisionAdmin extends Command
{
    protected $signature = 'app:provision-admin';

    protected $description = 'Create an administrator account interactively';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Administrator name'));
        $email = trim((string) $this->ask('Administrator email'));
        $npm = trim((string) $this->ask('Administrator NPM (8 digits)'));
        $password = (string) $this->secret('Administrator password (minimum 12 characters)');

        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A name and valid email address are required.');

            return self::FAILURE;
        }

        if (! preg_match('/^\d{8}$/', $npm)) {
            $this->error('NPM must contain exactly 8 digits.');

            return self::FAILURE;
        }

        if (mb_strlen($password) < 12) {
            $this->error('The password must contain at least 12 characters.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with this email address already exists.');

            return self::FAILURE;
        }

        if (User::query()->where('npm', $npm)->exists()) {
            $this->error('A user with this NPM already exists.');

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'npm' => $npm,
            'role' => 'admin',
            'password' => Hash::make($password),
        ]);

        $this->info('Administrator account created.');

        return self::SUCCESS;
    }
}
