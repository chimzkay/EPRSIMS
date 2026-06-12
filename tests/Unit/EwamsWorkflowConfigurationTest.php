<?php

namespace Tests\Unit;

use App\Models\Memo;
use App\Services\WorkflowService;
use Tests\TestCase;

class EwamsWorkflowConfigurationTest extends TestCase
{
    public function test_each_enterprise_module_has_a_workflow_and_completion_state(): void
    {
        $modules = config('ewams.modules');

        $this->assertCount(6, $modules);

        foreach ($modules as $module) {
            $this->assertNotEmpty($module['workflow']);
            $this->assertNotEmpty($module['completion_label']);
        }
    }

    public function test_transaction_modules_define_the_supporting_record_to_create(): void
    {
        $modules = config('ewams.modules');

        $this->assertSame(
            'memo',
            $modules['non_payment_administrative']['artifact']
        );
        $this->assertSame(
            'payment_schedule',
            $modules['administrative_payments']['artifact']
        );
        $this->assertSame(
            'fuel_drawing',
            $modules['fuel_drawing']['artifact']
        );
        $this->assertSame(
            'purchase_requisition',
            $modules['procurement']['artifact']
        );
    }

    public function test_memo_type_resolves_the_correct_enterprise_module(): void
    {
        $service = app(WorkflowService::class);

        $administrative = new Memo([
            'memo_type' => 'Public Notice',
            'path_type' => 'PATH_A',
        ]);
        $payment = new Memo([
            'memo_type' => 'Allowances',
            'path_type' => 'PATH_A',
        ]);
        $procurement = new Memo([
            'memo_type' => 'Procurement Request',
            'path_type' => 'PROCUREMENT',
        ]);

        $this->assertSame(
            'non_payment_administrative',
            $service->moduleForMemo($administrative)
        );
        $this->assertSame(
            'administrative_payments',
            $service->moduleForMemo($payment)
        );
        $this->assertSame(
            'procurement',
            $service->moduleForMemo($procurement)
        );
        $this->assertNotContains(
            'Purchase Requisition',
            config('ewams.modules.procurement.memo_types')
        );
        $this->assertSame(
            ['Procurement Request'],
            config('ewams.modules.procurement.memo_types')
        );
        $this->assertSame(
            'Terms of Reference (TOR), Service Completion Report',
            config(
                'ewams.modules.procurement.type_details.Services.documents'
            )
        );
    }

    public function test_procurement_template_contains_both_council_secretary_stages(): void
    {
        $memo = new Memo([
            'memo_type' => 'Goods',
            'path_type' => 'PROCUREMENT',
        ]);

        $roles = app(WorkflowService::class)->templateForMemo($memo)['roles'];

        $this->assertSame(2, collect($roles)->filter(
            fn ($role) => $role === 'Council Secretary'
        )->count());
        $this->assertSame('Director Finance', $roles[2]);
        $this->assertSame('Council Secretary', $roles[3]);
        $this->assertSame('Chief Procurement Officer', $roles[4]);
        $this->assertSame([
            'Internal Auditor',
            'Council Secretary',
            'Director Finance',
            'Accounts Officer',
            'Director Finance',
        ], array_slice($roles, 5));
    }

    public function test_procurement_categories_include_common_council_requests(): void
    {
        $categories = config('ewams.modules.procurement.categories');

        $this->assertContains('Meals and Refreshments', $categories);
        $this->assertContains('Stationery', $categories);
        $this->assertContains('Fuel Requisition', $categories);
        $this->assertContains('Venue Hire', $categories);
        $this->assertContains('Equipment Hire', $categories);
    }

    public function test_non_payment_workflow_stops_after_council_secretary(): void
    {
        $memo = new Memo([
            'memo_type' => 'Public Notice',
            'path_type' => 'NON_PAYMENT_ADMINISTRATIVE',
        ]);

        $roles = app(WorkflowService::class)->templateForMemo($memo)['roles'];

        $this->assertSame([
            'Requesting Officer',
            'HOD',
            'Council Secretary',
        ], $roles);
        $this->assertNotContains('Director Finance', $roles);
        $this->assertNotContains('Accounts Officer', $roles);
    }

    public function test_fuel_drawing_goes_directly_to_council_secretary(): void
    {
        $memo = new Memo([
            'memo_type' => 'Fuel Drawing',
            'path_type' => 'FUEL_DRAWING',
        ]);

        $template = app(WorkflowService::class)->templateForMemo($memo);

        $this->assertSame('fuel_drawing', $template['key']);
        $this->assertSame([
            'Requesting Officer',
            'Council Secretary',
        ], $template['roles']);
        $this->assertNotContains('HOD', $template['roles']);
        $this->assertNotContains('Director Finance', $template['roles']);
        $this->assertNotContains(
            'Chief Procurement Officer',
            $template['roles']
        );
        $this->assertSame(
            'Approved for Fuel Drawing',
            $template['completion_label']
        );
    }

    public function test_payment_workflow_is_pre_audited_before_director_finance(): void
    {
        $memo = new Memo([
            'memo_type' => 'Allowances',
            'path_type' => 'PAYMENT',
        ]);

        $roles = app(WorkflowService::class)->templateForMemo($memo)['roles'];

        $this->assertSame([
            'Requesting Officer',
            'HOD',
            'Council Secretary',
            'Internal Auditor',
            'Director Finance',
            'Accounts Officer',
            'Director Finance',
        ], $roles);
        $this->assertLessThan(
            array_search('Director Finance', $roles, true),
            array_search('Internal Auditor', $roles, true)
        );
        $this->assertSame(
            'Director Finance',
            $roles[array_key_last($roles)]
        );
    }

    public function test_allowance_claims_are_not_separate_memo_types(): void
    {
        $module = config('ewams.modules.administrative_payments');

        $this->assertContains('Allowances', $module['memo_types']);
        $this->assertNotContains('Workshops', $module['memo_types']);
        $this->assertNotContains('Sitting Allowance', $module['memo_types']);
        $this->assertNotContains('Transport Refund', $module['memo_types']);
    }
}
