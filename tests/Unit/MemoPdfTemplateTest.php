<?php

namespace Tests\Unit;

use App\Models\Memo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class MemoPdfTemplateTest extends TestCase
{
    public function test_pdf_mode_contains_no_images_that_require_gd(): void
    {
        $memo = new Memo([
            'memo_number' => 'MEM-TEST',
            'path_type' => 'NON_PAYMENT_ADMINISTRATIVE',
            'memo_type' => 'Public Notice',
            'subject' => 'Keep Zimba Clean',
            'description' => 'Testing public notice output.',
        ]);
        $memo->setRelation('approvalActions', collect());
        $memo->setRelation('budgetAllocations', collect());
        $memo->setRelation('requestingOfficer', null);
        $memo->setRelation('department', null);
        $memo->setRelation('selectedCouncilBankAccount', null);

        $html = Blade::render(
            file_get_contents(resource_path('views/memos/print.blade.php')),
            ['memo' => $memo, 'pdfMode' => true]
        );

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('ZIMBA TOWN COUNCIL', $html);
        $this->assertStringContainsString('OFFICE OF THE COUNCIL SECRETARY', $html);
        $this->assertStringContainsString(
            '@page { size: A4 portrait;',
            $html
        );

        $output = Pdf::loadHTML($html)->output();

        $this->assertStringStartsWith('%PDF-', $output);
    }
}
