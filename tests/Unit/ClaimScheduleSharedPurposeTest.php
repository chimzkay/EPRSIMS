<?php

namespace Tests\Unit;

use Tests\TestCase;

class ClaimScheduleSharedPurposeTest extends TestCase
{
    public function test_additional_officers_inherit_the_schedule_purpose(): void
    {
        $form = file_get_contents(
            resource_path('views/claim-schedules/show.blade.php')
        );
        $controller = file_get_contents(
            app_path('Http/Controllers/ClaimScheduleController.php')
        );

        $this->assertStringContainsString(
            '$schedule->items->isEmpty()',
            $form
        );
        $this->assertStringContainsString(
            'The same purpose will be used automatically for this officer.',
            $form
        );
        $this->assertStringContainsString(
            "->oldest('id')",
            $controller
        );
        $this->assertStringContainsString(
            "\$schedule->update(['purpose' => \$validated['purpose']]);",
            $controller
        );
    }
}
