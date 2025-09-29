<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Events\TenantCreated;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class CreateTenantCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:create {name} {--id=} {--seed}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new tenant (auto domain: {name}.localhost) and provision its database & migrations';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $name = strtolower($this->argument('name'));
        $tenantId = $this->option('id') ?: $name;

        // Validar nombre simple (solo letras, números y guiones)
        if (!preg_match('/^[a-z0-9-]+$/', $name)) {
            $this->error('Nombre de tenant inválido. Usa solo letras minúsculas, números y guiones (ej: empresa1).');
            return 1;
        }

    // Dominio para BD (solo subdominio). Usamos InitializeTenancyBySubdomain,
    // por lo que en la tabla `domains.domain` debemos guardar SOLO el subdominio (p. ej. "empresa2").
    // El host completo para acceder localmente será "{name}.localhost" (puerto 8000 al servir).
    $subdomain = $name;

        try {
            // 1. Buscar o crear el tenant (id = name por defecto)
            $tenant = Tenant::find($tenantId);
            if (! $tenant) {
                $tenant = Tenant::create(['id' => $tenantId]);
            }

            // 2. Asegurar el dominio asociado (guardar SOLO el subdominio)
            if (! Domain::where('domain', $subdomain)->exists()) {
                Domain::create([
                    'domain' => $subdomain,
                    'tenant_id' => $tenant->getTenantKey(),
                ]);
            }

            $this->info("✅ Tenant created successfully!");
            $this->line("   - Tenant ID: {$tenant->getTenantKey()}");
            $this->line("   - Subdomain: {$subdomain}");
            $this->line("   - Database: tenant{$tenant->getTenantKey()}");

            // 3. Provisión inmediata: crear DB y migrar
            $this->newLine();
            $this->info('🛠  Creando base de datos del tenant...');
            /** @var \Stancl\Tenancy\Database\DatabaseManager $databaseManager */
            $databaseManager = app(\Stancl\Tenancy\Database\DatabaseManager::class);
            try {
                (new \Stancl\Tenancy\Jobs\CreateDatabase($tenant))->handle($databaseManager);
            } catch (\Stancl\Tenancy\Exceptions\TenantDatabaseAlreadyExistsException $e) {
                $this->line('   • La base de datos ya existe, se continúa.');
            } catch (\Stancl\Tenancy\Exceptions\TenantDatabaseUserAlreadyExistsException $e) {
                $this->line('   • El usuario de BD ya existe, se continúa.');
            }

            $this->info('📦 Ejecutando migraciones del tenant...'); // Migrations en database/tenant_migrations
            $this->runMigrationsForTenant($tenant, (bool) $this->option('seed'));

            // Opcional: sembrar datos si se solicita
            // (seeding is handled inside runMigrationsForTenant)

            $this->newLine();
            $this->info("🎉 Tenant listo!");
            $host = $subdomain . '.localhost';
            $this->line("   Accede en: http://{$host}:8000");

            return 0;

        } catch (\Exception $e) {
            $this->error("Failed to create tenant: {$e->getMessage()}");
            return 1;
        }
    }

    private function runMigrationsForTenant(Tenant $tenant, bool $seed = false): void
    {
        $conn = 'tenant_runtime_' . $tenant->getTenantKey();
        $base = Config::get('database.connections.mysql');
        $dbName = $tenant->database()->getName();

        $config = array_merge($base, [ 'database' => $dbName ]);
        Config::set("database.connections.{$conn}", $config);
        DB::purge($conn);

        // Run migrations with explicit connection
        Artisan::call('migrate', [
            '--database' => $conn,
            '--path' => database_path('tenant_migrations'),
            '--realpath' => true,
            '--force' => true,
        ]);

        if ($seed) {
            Artisan::call('db:seed', [
                '--database' => $conn,
                '--class' => 'DatabaseSeeder',
                '--force' => true,
            ]);
        }
    }

    // Deprecated: el dominio ahora se genera automáticamente usando {name}.localhost
}
