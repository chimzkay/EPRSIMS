<?php

namespace Tests\Unit;

use Tests\TestCase;

class DirectorFinancePaymentScheduleCsvTest extends TestCase
{
    public function test_director_finance_workspace_has_payment_schedule_csv(): void
    {
        $view = file_get_contents(
            resource_path('views/memos/show.blade.php')
        );
        $routes = file_get_contents(base_path('routes/web.php'));
        $controller = file_get_contents(
            app_path('Http/Controllers/ClaimScheduleController.php')
        );

        $this->assertStringContainsString(
            'Download Payment Schedule CSV',
            $view
        );
        $this->assertStringContainsString(
            "hasEffectiveRole('Director Finance')",
            $view
        );
        $this->assertStringContainsString(
            "name('claims.payment-schedule.csv')",
            $routes
        );
        $this->assertStringContainsString(
            'downloadPaymentScheduleCsv',
            $controller
        );
        $this->assertStringContainsString(
            '-payment-schedule.csv',
            $controller
        );
        $this->assertStringContainsString(
            'streamPaymentScheduleCsv',
            $controller
        );
        $this->assertMatchesRegularExpression(
            '/fputcsv\(\$stream, \[\s*\'Payee\',\s*\'Account Number\',\s*\'Sort Code\',\s*\'Amount\',\s*\'Reference\',\s*\]\);/s',
            $controller
        );
        $this->assertStringContainsString(
            '$item->total_amount',
            $controller
        );
        $this->assertStringContainsString(
            '$item->purpose ?: $schedule->purpose',
            $controller
        );
    }
}
