<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Events\TenantCreated;

class CreateTenantCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:create {domain} {--id=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new tenant with domain';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $domain = $this->argument('domain');
        $tenantId = $this->option('id') ?: null;

        // Validar formato de dominio
        if (!$this->isValidDomain($domain)) {
            $this->error('Invalid domain format. Use: empresa1.midominio.com');
            return 1;
        }

        try {
            // Crear el tenant
            $tenant = Tenant::create($tenantId ? ['id' => $tenantId] : []);

            // Crear el dominio asociado
            Domain::create([
                'domain' => $domain,
                'tenant_id' => $tenant->getTenantKey(),
            ]);

            $this->info("✅ Tenant created successfully!");
            $this->line("   - Tenant ID: {$tenant->getTenantKey()}");
            $this->line("   - Domain: {$domain}");
            $this->line("   - Database: tenant{$tenant->getTenantKey()}");
            
            $this->newLine();
            $this->info("🔄 Triggering tenant creation events...");
            
            // Disparar el evento TenantCreated manualmente
            event(new TenantCreated($tenant));
            
            $this->newLine();
            $this->info("🎉 Tenant is ready to use!");
            $this->line("   Access at: http://{$domain}");

            return 0;

        } catch (\Exception $e) {
            $this->error("Failed to create tenant: {$e->getMessage()}");
            return 1;
        }
    }

    private function isValidDomain(string $domain): bool
    {
        return filter_var('http://' . $domain, FILTER_VALIDATE_URL) !== false;
    }
}
