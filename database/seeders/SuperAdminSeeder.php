<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    /**
     * Seed initial platform Super Admin strictly from environment variables (never hardcoded).
     */
    public function run(): void
    {
        $email = trim((string) env('SUPER_ADMIN_EMAIL', ''));
        $password = (string) env('SUPER_ADMIN_PASSWORD', '');

        if ($email === '' || strlen($password) < 12) {
            return;
        }

        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $admin = User::where('email', $email)->first();

        if (! $admin) {
            $admin = new User([
                'name' => (string) env('SUPER_ADMIN_NAME', 'SABAYRA Super Admin'),
                'email' => $email,
                'password' => Hash::make($password),
            ]);
        }

        // Never silently overwrite an existing admin's password during automated seeding
        $admin->forceFill([
            'is_super_admin' => true,
            'status' => 'active',
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();

        if (! $admin->hasRole('super_admin')) {
            $admin->assignRole($role);
        }
    }
}
