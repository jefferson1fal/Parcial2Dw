<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class ProvisionAllTenants extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:provision {--seed : Run tenant seeders after migrating}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create databases for all tenants (if missing) and run tenant migrations (optionally seed)';

    public function handle(): int
    {
        $this->info('Starting tenants provisioning...');
        $seed = (bool) $this->option('seed');

    /** @var \Stancl\Tenancy\Database\DatabaseManager $dbManager */
    $dbManager = app(\Stancl\Tenancy\Database\DatabaseManager::class);

        $count = 0;
        Tenant::chunk(50, function ($tenants) use (&$count, $dbManager, $seed) { // Procesa en lotes para no agotar memoria
            foreach ($tenants as $tenant) {
                $count++;
                $this->newLine();
                $this->line('Tenant: ' . $tenant->getTenantKey());

                // Create DB if not exists
                $this->info(' - Ensuring database exists...');
                try { // Intentar crear BD y usuario asociado
                    (new \Stancl\Tenancy\Jobs\CreateDatabase($tenant))->handle($dbManager);
                } catch (\Stancl\Tenancy\Exceptions\TenantDatabaseAlreadyExistsException $e) {
                    $this->line('   • Database already exists, skipping create.');
                } catch (\Stancl\Tenancy\Exceptions\TenantDatabaseUserAlreadyExistsException $e) {
                    $this->line('   • Database user already exists, skipping user create.');
                }

                // Run migrations against an explicit runtime connection targeting the tenant DB
                $this->info(' - Running migrations...');
                $conn = 'tenant_runtime_' . $tenant->getTenantKey();
                $base = config('database.connections.mysql');
                $dbName = $tenant->database()->getName();
                $config = array_merge($base, [ 'database' => $dbName ]);
                Config::set("database.connections.{$conn}", $config);
                DB::purge($conn);

                Artisan::call('migrate', [ // Ejecuta migraciones tenant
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
        });

        $this->newLine();
        $this->info("Provisioned {$count} tenants.");
        return 0;
    }
}
