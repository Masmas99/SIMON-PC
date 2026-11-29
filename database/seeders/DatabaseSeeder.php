<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['id' => 1, 'name' => 'Super Admin', 'slug' => 'super_admin'],
            ['id' => 2, 'name' => 'Admin', 'slug' => 'admin'],
            ['id' => 3, 'name' => 'Viewer', 'slug' => 'viewer'],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['id' => $role['id']],
                ['name' => $role['name'], 'slug' => $role['slug']]
            );
        }

        // Seed initial Super Admin user
        DB::table('users')->updateOrInsert(
            ['username' => 'mashudi'],
            [
                'role_id' => 1,
                'full_name' => 'mashudi',
                'email' => 'masamasmas88@gmail.com',
                'password' => \Illuminate\Support\Facades\Hash::make('mashudi123'),
                'is_active' => true,
                'failed_attempts' => 0,
                'locked_until' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
