<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name'        => 'Super Admin',
                'slug'        => Role::SUPER_ADMIN,
                'description' => 'Full system access. Manages all users, settings, and data.',
            ],
            [
                'name'        => 'Admin',
                'slug'        => Role::ADMIN,
                'description' => 'Administrative access. Manages bookings, packages, and reports.',
            ],
            [
                'name'        => 'Wedding Planner',
                'slug'        => Role::WEDDING_PLANNER,
                'description' => 'Manages assigned events, checklists, timelines, and vendors.',
            ],
            [
                'name'        => 'Customer',
                'slug'        => Role::CUSTOMER,
                'description' => 'Books wedding packages and tracks event progress.',
            ],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
