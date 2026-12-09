<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('services.admin.email');

        if (User::query()->where('email', $email)->exists()) {
            $this->command?->info("Super admin {$email} already exists.");

            return;
        }

        $password = config('services.admin.password') ?: Str::password(14, symbols: false);

        User::query()->create([
            'name' => config('services.admin.name'),
            'email' => $email,
            'password' => $password,
            'role' => Role::SuperAdmin,
            'designation' => 'Owner',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->command?->info("Super admin created: {$email}".(config('services.admin.password') ? ' (password from ADMIN_PASSWORD)' : " / password: {$password}"));
    }
}
