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

        // Read headers
        $headers = fgetcsv($file);

        // Remove BOM and normalize header case
        $headers = array_map(function ($header) {
            $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);

            return strtolower(trim($header));
        }, $headers);

        $imported = 0;

        while (($row = fgetcsv($file)) !== false) {

            // Fix encoding (smart quotes etc.)
            $row = array_map(function ($value) {
                return mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
            }, $row);

            $data = array_combine($headers, $row);

            $accountCode = trim($data['code'] ?? '');
            $accountName = trim($data['description'] ?? '');

            if (empty($accountCode)) {
                continue;
            }

            ChartOfAccount::create([
                'financial_year_id' => $activeYear->id,
                'account_code' => $accountCode,
                'account_name' => $accountName,
            ]);

            $imported++;
        }

        fclose($file);

        $this->info("Chart of Accounts imported successfully. Rows imported: {$imported}");
    }
}
