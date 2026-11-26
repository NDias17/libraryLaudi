<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Create or update the first administrator from environment variables.
     *
     * This seeder deliberately refuses to run without ADMIN_EMAIL and
     * ADMIN_PASSWORD, so no credentials ever live in the repository.
     */
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn(
                'AdminUserSeeder ignorado: defina ADMIN_EMAIL e ADMIN_PASSWORD no .env.',
            );

            return;
        }

        $user = User::query()->firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => config('admin.name'),
            'password' => $password,
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ])->save();

        $this->command?->info("Administrador garantido: {$email}");
    }
}
