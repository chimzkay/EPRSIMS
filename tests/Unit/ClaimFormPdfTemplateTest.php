<?php

namespace Tests\Unit;

use App\Models\ClaimSchedule;
use App\Models\ClaimScheduleItem;
use App\Models\Memo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ClaimFormPdfTemplateTest extends TestCase
{
    public function test_claim_form_renders_as_an_individual_a4_pdf_page(): void
    {
        $item = new ClaimScheduleItem([
            'officer_name' => 'Test Officer',
            'position' => 'Procurement Officer',
            'department' => 'Procurement',
            'purpose' => str_repeat(
                'Attend an official council activity. ',
                8
            ),
            'claim_date' => '2026-06-09',
            'days_hours' => 2,
            'primary_allowance_type' => 'subsistence',
            'primary_allowance_amount' => 1500,
            'transport_amount' => 200,
            'total_amount' => 3200,
            'bank_name' => 'Test Bank',
            'bank_branch_name' => 'Zimba',
            'bank_account_number' => '123456',
            'bank_sort_code' => '010101',
            'signature_type' => 'system',
            'signed_at' => '2026-06-09 12:00:00',
        ]);
        $item->setRelation('fuels', collect());
        $item->setRelation('fromDistrict', null);
        $item->setRelation('toDistrict', null);

        $schedule = new ClaimSchedule([
            'schedule_number' => 'CLM-TEST',
            'activity_date' => '2026-06-09',
            'purpose' => 'Official council duty',
        ]);
        $schedule->setRelation('items', collect([$item]));

        $memo = new Memo([
            'memo_number' => 'MEM-TEST',
            'memo_type' => 'Subsistence Allowance',
        ]);
        $memo->setRelation('approvalActions', collect());
        $memo->setRelation('department', null);
        $memo->setRelation('requestingOfficer', null);

        $html = Blade::render(
            file_get_contents(
                resource_path('views/claim-schedules/print.blade.php')
            ),
            [
                'memo' => $memo,
                'schedule' => $schedule,
                'pdfMode' => true,
                'autoPrint' => false,
            ]
        );

        $this->assertStringContainsString('ZIMBA TOWN COUNCIL', $html);
        $this->assertStringContainsString(
            'Subsistence Allowance Claim Form',
            $html
        );
        $this->assertStringContainsString('Head of Department', $html);
        $this->assertStringContainsString(
            'Pre-Audited By (Internal Auditor)',
            $html
        );
        $this->assertStringContainsString(
            'Attend an official council activity',
            $html
        );
        $this->assertStringContainsString('size: A4 portrait', $html);
        $this->assertStringContainsString('page-break-after: always', $html);
        $this->assertStringNotContainsString(
            '<section class="claim-page page-break">',
            $html
        );

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
        $pdf->render();
        $this->assertSame(1, $pdf->getCanvas()->get_page_count());
        $output = $pdf->output();

        $this->assertStringStartsWith('%PDF-', $output);
    }
}
