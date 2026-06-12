<?php

namespace Tests\Unit;

use Tests\TestCase;

class MemoPreSubmissionReviewTest extends TestCase
{
    public function test_requesting_officer_can_review_draft_documents_before_submission(): void
    {
        $workspace = file_get_contents(
            resource_path('views/memos/show.blade.php')
        );
        $print = file_get_contents(
            resource_path('views/memos/print.blade.php')
        );
        $routes = file_get_contents(base_path('routes/web.php'));

        $this->assertStringContainsString(
            "route('memos.preview', \$memo)",
            $workspace
        );
        $this->assertStringContainsString(
            'View Claim Schedule',
            $workspace
        );
        $this->assertStringContainsString(
            'href="#memo-attachments"',
            $workspace
        );
        $this->assertStringContainsString(
            'id="memo-attachments"',
            $workspace
        );
        $this->assertStringContainsString(
            "->name('preview')",
            $routes
        );
        $this->assertStringContainsString(
            'DRAFT PREVIEW - NOT YET SUBMITTED OR APPROVED',
            $print
        );
        $this->assertStringContainsString(
            '@unless($previewMode)',
            $print
        );
    }

    public function test_employee_department_is_loaded_but_corrections_are_preserved(): void
    {
        $form = file_get_contents(
            resource_path('views/claim-schedules/show.blade.php')
        );
        $controller = file_get_contents(
            app_path('Http/Controllers/ClaimScheduleController.php')
        );

        $this->assertStringContainsString(
            "item?.department?.name || ''",
            $form
        );
        $this->assertStringContainsString(
            'Department (editable)',
            $form
        );
        $this->assertStringContainsString(
            "blank(\$validated['department'] ?? null)",
            $controller
        );
    }
}
