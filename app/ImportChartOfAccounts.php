<?php

namespace App\Console\Commands;

use App\Models\ChartOfAccount;
use App\Models\FinancialYear;
use Illuminate\Console\Command;

class ImportChartOfAccounts extends Command
{
    protected $signature = 'import:coa';

    protected $description = 'Import Chart of Accounts from CSV file';

    public function handle()
    {
        $path = storage_path('app/coa_2026.csv');

        if (! file_exists($path)) {
            $this->error('CSV file not found in storage/app/');

            return;
        }

        $activeYear = FinancialYear::getActiveYear();

        if (! $activeYear) {
            $this->error('No active financial year found.');

            return;
        }

        $file = fopen($path, 'r');

        // Read header row
        $headers = fgetcsv($file);

        if (! $headers) {
            $this->error('CSV file is empty.');

            return;
        }

        $imported = 0;

        while (($row = fgetcsv($file)) !== false) {

            $data = array_combine($headers, $row);

            if (! isset($data['CODE']) || empty($data['CODE'])) {
                continue;
            }

            ChartOfAccount::create([
                'financial_year_id' => $activeYear->id,
                'account_code' => trim($data['CODE']),
                'account_name' => trim($data['DESCRIPTION'] ?? ''),
            ]);

            $imported++;
        }

        fclose($file);

        $this->info("Chart of Accounts imported successfully. Rows imported: {$imported}");
    }
}
