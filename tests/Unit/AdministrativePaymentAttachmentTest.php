<?php

namespace Tests\Unit;

use Tests\TestCase;

class AdministrativePaymentAttachmentTest extends TestCase
{
    public function test_administrative_payment_upload_types_are_supported(): void
    {
        $form = file_get_contents(
            resource_path('views/memos/create.blade.php')
        );
        $controller = file_get_contents(
            app_path('Http/Controllers/MemoController.php')
        );

        $this->assertStringContainsString(
            'name="invitation_letter"',
            $form
        );
        $this->assertStringContainsString(
            'name="administrative_memo"',
            $form
        );
        $this->assertStringContainsString(
            'name="implementation_plan"',
            $form
        );
        foreach ([
            'invoice',
            'salary_schedule',
            'nhima_schedule',
            'zra_schedule',
            'madison_funeral_schedule',
            'napsa_schedule',
            'payment_schedule_document',
            'service_level_agreement',
            'administrative_contract',
        ] as $category) {
            $this->assertStringContainsString(
                "'field' => '{$category}'",
                $form
            );
            $this->assertStringContainsString(
                "'{$category}' => false",
                $controller
            );
        }
        $this->assertStringContainsString(
            "'invitation_letter' => false",
            $controller
        );
        $this->assertStringContainsString(
            "'implementation_plan' => false",
            $controller
        );
        $this->assertStringNotContainsString(
            ':required="isAdministrativePayments"',
            $form
        );
        $this->assertSame(
            4,
            substr_count($form, 'View Upload')
        );
        $this->assertStringContainsString(
            "selectUpload('invitation_letter'",
            $form
        );
        $this->assertStringContainsString(
            'URL.createObjectURL(file)',
            $form
        );
    }
}
