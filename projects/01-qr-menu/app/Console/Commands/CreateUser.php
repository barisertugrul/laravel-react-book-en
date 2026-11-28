<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Registration is closed, so the admin account is created from the command line:
 *   php artisan user:create
 */
#[Signature('user:create')]
#[Description('Creates a new user who can sign in to the dashboard')]
class CreateUser extends Command
{
    public function handle(): int
    {
        // Laravel Prompts: interactive command-line questions with validation
        $name = text('Full name', required: true);
        $email = text('Email', required: true, validate: fn (string $value) => Validator::make(
            ['email' => $value],
            ['email' => ['email', 'unique:users,email']],
        )->errors()->first('email') ?: null);
        $password = password('Password (at least 8 characters)', required: true, validate: fn (string $value) => strlen($value) < 8 ? 'The password must be at least 8 characters.' : null);

        User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => $password,       // the model's 'hashed' cast hashes the password
            'email_verified_at' => now(),  // an account created from the CLI counts as verified
        ]);

        $this->info("{$email} created. You can now sign in at /login.");

        return self::SUCCESS;
    }
}
