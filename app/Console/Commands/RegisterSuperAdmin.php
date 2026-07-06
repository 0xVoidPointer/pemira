<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class RegisterSuperAdmin extends Command
{
    protected $signature = 'app:register-superadmin
                            {--name= : Full name}
                            {--email= : Email address}
                            {--password= : Password (will prompt if missing)}';

    protected $description = 'Register a new superadmin user';

    public function handle(): int
    {
        $name = $this->option('name') ?? $this->ask('Name');
        $email = $this->option('email') ?? $this->ask('Email');

        if (User::query()->where('email', $email)->exists()) {
            $this->error("Email {$email} already exists.");

            return 1;
        }

        $password = $this->option('password') ?? $this->secret('Password');

        if (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return 1;
        }

        $user = User::query()->create([
            'role' => UserRole::SuperAdmin,
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        $this->info("SuperAdmin created: {$user->email} ({$user->id})");

        return 0;
    }
}
