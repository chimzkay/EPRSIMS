<?php

namespace Tests\Unit;

use Tests\TestCase;

class FuelDrawingMemoTest extends TestCase
{
    public function test_create_form_collects_fuel_drawing_details(): void
    {
        $form = file_get_contents(
            resource_path('views/memos/create.blade.php')
        );

        foreach ([
            'fuel_activity',
            'fuel_source',
            'fuel_driver',
            'fuel_vehicle_registration',
            'fuel_type',
            'fuel_litres',
            'fuel_request_date',
        ] as $field) {
            $this->assertStringContainsString(
                'name="' . $field . '"',
                $form
            );
        }

        $this->assertStringContainsString(
            "this.moduleKey === 'fuel_drawing'",
            $form
        );
        $this->assertStringContainsString(
            'goes directly to the Council Secretary',
            $form
        );
    }

    public function test_fuel_details_are_shown_in_workspace_and_memo_template(): void
    {
        $workspace = file_get_contents(
            resource_path('views/memos/show.blade.php')
        );
        $print = file_get_contents(
            resource_path('views/memos/print.blade.php')
        );
        $controller = file_get_contents(
            app_path('Http/Controllers/MemoController.php')
        );

        $this->assertStringContainsString(
            'Fuel Drawing Request',
            $workspace
        );

        foreach ([
            'Activity / Purpose',
            'Fuel Held At',
            'Driver / Responsible Officer',
            'Vehicle / Equipment',
            'Fuel Requested',
        ] as $label) {
            $this->assertStringContainsString($label, $workspace);
            $this->assertStringContainsString($label, $print);
        }

        $this->assertStringContainsString(
            "'status' => 'Draft'",
            $controller
        );
        $this->assertStringContainsString(
            "'Pending ' . \$pending->role_required",
            $controller
        );
    }
}
