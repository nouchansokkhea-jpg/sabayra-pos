<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateSuperAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:create-super-admin
                            {--email= : The email address of the super admin (or SUPER_ADMIN_EMAIL env)}
                            {--password= : The initial password (or SUPER_ADMIN_PASSWORD env)}
                            {--name=SABAYRA Super Admin : The display name of the super admin}
                            {--reset-password : Explicitly overwrite the password if the user already exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Provision or promote a platform super administrator without hardcoded credentials';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = trim((string) ($this->option('email') ?: env('SUPER_ADMIN_EMAIL', '')));
        $password = (string) ($this->option('password') ?: env('SUPER_ADMIN_PASSWORD', ''));
        $name = trim((string) $this->option('name')) ?: 'SABAYRA Super Admin';

        if ($email === '' && $this->input->isInteractive()) {
            $email = trim((string) $this->ask('Super Admin email address'));
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('A valid --email option or SUPER_ADMIN_EMAIL environment variable is required.');

            return Command::FAILURE;
        }

        $existing = User::where('email', $email)->first();

        if (! $existing && $password === '' && $this->input->isInteractive()) {
            $password = (string) $this->secret('Initial Super Admin password (min 12 chars)');
        }

        if (! $existing && strlen($password) < 12) {
            $this->error('A strong password of at least 12 characters is required when creating a new Super Admin.');

            return Command::FAILURE;
        }

        $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        if ($existing) {
            $updates = [
                'is_super_admin' => true,
                'status' => 'active',
                'email_verified_at' => $existing->email_verified_at ?? now(),
            ];

            if ($this->option('reset-password')) {
                if (strlen($password) < 12) {
                    $this->error('Password reset requires a strong --password / SUPER_ADMIN_PASSWORD of at least 12 characters.');

                    return Command::FAILURE;
                }
                $updates['password'] = Hash::make($password);
            }

            $existing->forceFill($updates)->save();
            $user = $existing;
        } else {
            $user = new User([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ]);
            $user->forceFill([
                'is_super_admin' => true,
                'status' => 'active',
                'email_verified_at' => now(),
            ])->save();
        }

        if (! $user->hasRole('super_admin')) {
            $user->assignRole($role);
        }

        $this->info("Super Admin [{$user->email}] is configured and active.");

        return Command::SUCCESS;
    }
}
