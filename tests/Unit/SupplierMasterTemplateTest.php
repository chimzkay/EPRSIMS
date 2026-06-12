<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class SupplierMasterTemplateTest extends TestCase
{
    public function test_supplier_page_contains_single_bulk_and_required_fields(): void
    {
        $index = file_get_contents(
            dirname(__DIR__, 2) . '/resources/views/suppliers/index.blade.php'
        );
        $form = file_get_contents(
            dirname(__DIR__, 2)
                . '/resources/views/suppliers/partials/form.blade.php'
        );

        $this->assertStringContainsString('Add Single Supplier', $index);
        $this->assertStringContainsString('Bulk Suppliers', $index);

        foreach ([
            'supplier_name',
            'tpin',
            'pacra_number',
            'zppa_registration_number',
            'supplier_category_id',
            'subcategory',
            'contact_person',
            'phone',
            'email',
            'physical_address',
            'status',
            'expiry_date',
            'bank_account_number',
        ] as $field) {
            $this->assertStringContainsString(
                'name="' . $field . '"',
                $form
            );
        }
    }
}
