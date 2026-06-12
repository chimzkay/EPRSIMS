<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const BANK_NAME = 'INDO-ZAMBIA BANK LIMITED';

    private const OPENING_BALANCES = [
        'General Fund' => 16632.93,
        'Salaries' => 1912.84,
        'CDF' => 13788393.32,
        'Rural Water' => 54270.45,
        'Plans' => 5970.74,
        'Revolving Fund' => 566567.05,
        'Truck Yard' => 46411.36,
        'District Fund' => 676073.82,
        'Devolved Sector' => 1042797.85,
    ];

    public function up(): void
    {
        DB::table('banks')->updateOrInsert(
            ['name' => self::BANK_NAME],
            [
                'short_name' => 'Indo-Zambia',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $bankId = DB::table('banks')
            ->where('name', self::BANK_NAME)
            ->value('id');

        foreach (self::OPENING_BALANCES as $accountName => $balance) {
            DB::table('council_bank_accounts')->updateOrInsert(
                [
                    'bank_id' => $bankId,
                    'account_name' => $accountName,
                ],
                [
                    'currency_code' => 'ZMW',
                    'opening_balance' => $balance,
                    'opening_balance_as_of' => '2026-01-01',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        $bankId = DB::table('banks')
            ->where('name', self::BANK_NAME)
            ->value('id');

        if (! $bankId) {
            return;
        }

        DB::table('council_bank_accounts')
            ->where('bank_id', $bankId)
            ->whereDate('opening_balance_as_of', '2026-01-01')
            ->whereIn('account_name', array_keys(self::OPENING_BALANCES))
            ->delete();
    }
};
