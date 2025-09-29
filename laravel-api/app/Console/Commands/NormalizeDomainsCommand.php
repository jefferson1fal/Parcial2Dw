<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Stancl\Tenancy\Database\Models\Domain;

class NormalizeDomainsCommand extends Command
{
    protected $signature = 'tenancy:domains:normalize {--dry-run}';
    protected $description = 'Ensure domain records store only the subdomain label when using InitializeTenancyBySubdomain';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $centralDomains = (array) config('tenancy.central_domains');

        $count = 0;
        $updated = 0;

        /** @var Domain $domain */
    foreach (Domain::cursor() as $domain) { // Recorre todos los dominios registrados
            $count++;
            $original = $domain->domain;

            $new = $original;
            foreach ($centralDomains as $central) {
                if (str_ends_with($new, '.'.$central)) {
                    $new = substr($new, 0, -1 * (strlen($central) + 1));
                    break;
                }
            }

            // Also trim accidental scheme or port if someone inserted them
            $new = preg_replace('#^https?://#i', '', $new);
            $new = preg_replace('#:\\d+$#', '', $new);

            if ($new !== $original) { // Solo actualiza si hubo cambio real
                $this->line("- {$original} -> {$new}");
                if (! $dry) {
                    $domain->domain = $new;
                    $domain->save();
                }
                $updated++;
            }
        }

        $this->info("Processed: {$count} domain records. Updated: {$updated}.");
        if ($dry) {
            $this->warn('Dry-run mode: no changes were saved. Run without --dry-run to apply.');
        }

        return 0;
    }
}
