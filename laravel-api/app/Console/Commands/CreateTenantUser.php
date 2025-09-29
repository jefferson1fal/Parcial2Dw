<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;

class CreateTenantUser extends Command
{
    protected $signature = 'tenant:user:create {tenant_id} {--name=} {--email=} {--password=} {--role=admin}';
    protected $description = 'Create a user inside a tenant database (for login testing)';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant_id');
        $name = $this->option('name') ?: 'Admin';
        $email = $this->option('email') ?: 'admin@' . $tenantId . '.test';
        $password = $this->option('password') ?: 'password123';
        $role = $this->option('role') ?: 'admin';

        $tenant = Tenant::find($tenantId); // Recupera tenant (ya debe existir)
        if (! $tenant) {
            $this->error("Tenant '{$tenantId}' not found");
            return 1;
        }

        $created = null; // Ejecutamos dentro del contexto del tenant
        $tenant->run(function () use (&$created, $name, $email, $password, $role) {
            $created = Usuario::create([
                'nombre' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'rol' => $role,
            ]);
        });

        $this->info('User created in tenant ' . $tenantId);
        $this->line(' - name: ' . $name);
        $this->line(' - email: ' . $email);
        $this->line(' - password: ' . $password);
        $this->line(' - role: ' . $role);
        return 0;
    }
}
