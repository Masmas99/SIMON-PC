<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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

        $passwordHash = Hash::make('simonpc');
        $now = now();

        $users = [
            [
                'role_id' => 1,
                'full_name' => 'Super Admin',
                'username' => 'superadmin',
                'email' => 'superadmin@simonpc.com',
            ],
            [
                'role_id' => 2,
                'full_name' => 'Administrator',
                'username' => 'admin',
                'email' => 'admin@simonpc.com',
            ],
            [
                'role_id' => 3,
                'full_name' => 'Viewer',
                'username' => 'viewer',
                'email' => 'viewer@simonpc.com',
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['username' => $user['username']],
                [
                    'role_id' => $user['role_id'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'password' => $passwordHash,
                    'is_active' => true,
                    'failed_attempts' => 0,
                    'locked_until' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
