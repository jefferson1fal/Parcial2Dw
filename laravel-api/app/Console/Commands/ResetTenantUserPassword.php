<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;

class ResetTenantUserPassword extends Command
{
    protected $signature = 'tenant:user:reset-password {tenant_id} {email} {--password=secret123}';
    protected $description = 'Reset the password of a user inside a specific tenant database';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant_id');
        $email = $this->argument('email');
        $password = (string) $this->option('password');

        $tenant = Tenant::find($tenantId); // Buscar tenant objetivo
        if (! $tenant) {
            $this->error("Tenant '{$tenantId}' not found");
            return 1;
        }

        $updated = false;
        $tenant->run(function () use ($email, $password, &$updated) { // Ejecutar dentro del contexto del tenant
            $user = Usuario::where('email', $email)->first();
            if (! $user) {
                return; // not found
            }
            $user->password = Hash::make($password);
            $user->save();
            $updated = true;
        });

        if (! $updated) {
            $this->error("User with email '{$email}' not found in tenant '{$tenantId}'.");
            return 1;
        }

        $this->info("Password updated for '{$email}' in tenant '{$tenantId}'.");
        $this->line('New password: ' . $password);
        return 0;
    }
}
