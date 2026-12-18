<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('slug', Role::SUPER_ADMIN)->firstOrFail();

        $email    = config('auth.super_admin.email') ?: env('SUPER_ADMIN_EMAIL', 'superadmin@starla.id');
        $name     = config('auth.super_admin.name') ?: env('SUPER_ADMIN_NAME', 'Super Admin');
        $password = config('auth.super_admin.password');

        if ($password === null || $password === '') {
            $password = env('SUPER_ADMIN_PASSWORD');
        }

        if (empty($password)) {
            throw new RuntimeException(
                'SUPER_ADMIN_PASSWORD is not configured. Please set a strong SUPER_ADMIN_PASSWORD in your environment before running SuperAdminSeeder.'
            );
        }

        // Check including soft-deleted accounts to remain idempotent and prevent duplicate email errors.
        $existingUser = User::withTrashed()->where('email', $email)->first();

        if ($existingUser) {
            if ((int) $existingUser->role_id !== (int) $role->id) {
                throw new RuntimeException(
                    "Account with email [{$email}] already exists with a different role. Refusing to overwrite role."
                );
            }

            return;
        }

        User::create([
            'role_id'           => $role->id,
            'name'              => $name,
            'email'             => $email,
            'phone'             => null,
            'password'          => Hash::make($password),
            'email_verified_at' => now(),
            'is_active'         => true,
        ]);
    }
}
