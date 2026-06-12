<?php

namespace Tests\Unit;

use Tests\TestCase;

class AllowanceClaimTypeTest extends TestCase
{
    public function test_allowance_workspace_contains_consolidated_claim_types(): void
    {
        $form = file_get_contents(
            resource_path('views/claim-schedules/show.blade.php')
        );
        $controller = file_get_contents(
            app_path('Http/Controllers/ClaimScheduleController.php')
        );

        $this->assertStringContainsString('Type of Claim', $form);
        $this->assertStringContainsString(
            'value="councillors_allowance"',
            $form
        );
        $this->assertStringNotContainsString(
            'value="workshop"',
            $form
        );
        $this->assertStringContainsString(
            "'councillors_allowance'",
            $controller
        );
        $this->assertStringContainsString(
            'value="sitting_allowance"',
            $form
        );
        $this->assertStringContainsString(
            'value="transport_refund"',
            $form
        );
        $this->assertStringContainsString(
            "'transport_refund'",
            $controller
        );
    }
}
