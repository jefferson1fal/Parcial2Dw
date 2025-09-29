<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class ListTenantTables extends Command
{
    protected $signature = 'tenant:tables {tenant_id}';
    protected $description = 'List tables inside a tenant database (useful to verify migrations ran)';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant_id');
        $tenant = Tenant::find($tenantId); // Tenant debe existir
        if (! $tenant) {
            $this->error("Tenant '{$tenantId}' not found");
            return 1;
        }

        $dbName = $tenant->database()->getName();
        $this->info("Listing tables for tenant '{$tenantId}' (DB: {$dbName})");

        // Consulta directa a la BD del tenant por nombre
    $tables = DB::select("SHOW TABLES FROM `{$dbName}`"); // Consulta directa a MySQL
        foreach ($tables as $row) {
            $values = array_values((array) $row);
            $this->line(' - ' . ($values[0] ?? json_encode($row)));
        }

        return 0;
    }
}
