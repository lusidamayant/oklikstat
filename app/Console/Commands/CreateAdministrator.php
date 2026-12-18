<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdministrator extends Command
{
    protected $signature = 'oklikstat:admin {email}';

    protected $description = 'Buat akun administrator pertama';

    public function handle(): int
    {
        if (User::where('role', 'admin')->exists() || ! $this->input->isInteractive()) {
            $this->error('Gunakan terminal interaktif untuk administrator pertama, lalu kelola akun melalui panel.');

            return self::FAILURE;
        }
        $data = validator(['email' => $this->argument('email'), 'password' => $this->secret('Kata sandi (minimal 12 karakter)')], [
            'email' => 'required|email|unique:users', 'password' => 'required|string|min:12',
        ])->validate();
        $user = new User(['name' => 'Administrator', ...$data]);
        $user->role = 'admin';
        $user->save();

        return self::SUCCESS;
    }
}
