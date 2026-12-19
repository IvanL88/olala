<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $production = app()->environment('production');

        $email = env('ADMIN_EMAIL') ?: ($production ? null : 'admin@olala.test');
        $password = env('ADMIN_PASSWORD') ?: ($production ? null : 'password');
        $name = env('ADMIN_NAME') ?: 'Admin Olala';

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL y ADMIN_PASSWORD no están definidos en el .env: no se crea el usuario admin.');

            return;
        }

        $role = Role::findOrCreate('admin');

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password],
        );

        $user->syncRoles([$role]);
    }
}
