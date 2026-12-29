<?php

namespace Core\Financials\Commands;

use Core\Financials\Services\AccountingCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

final class CheckAccountingSchema extends Command
{
    protected $signature = 'accounting:check-schema';

    protected $description = 'Verify accounting API columns without reading financial records';

    public function handle(): int
    {
        $ok = true;
        $required = AccountingCatalog::columns();
        $required['companies'][] = 'owner_id';
        $required['settings'] = ['key', 'value'];
        foreach ($required as $resource => $fields) {
            $table = str_replace('-', '_', $resource);
            $missing = array_diff($fields, Schema::getColumnListing($table));
            if ($missing) {
                $this->error($table.' missing '.implode(', ', $missing));
                $ok = false;
            }
        }

        if (! $ok) {
            return self::FAILURE;
        }

        $this->info('Accounting API schema ready.');

        return self::SUCCESS;
    }
}
