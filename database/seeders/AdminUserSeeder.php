<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::findOrCreate('admin');

        $user = User::query()->updateOrCreate(
            ['email' => 'admin@olala.test'],
            ['name' => 'Admin Olala', 'password' => 'password'],
        );

        $user->syncRoles([$role]);
    }
}