<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\PublicNoticeSigningService;
use Tests\TestCase;

class PublicNoticeSigningServiceTest extends TestCase
{
    public function test_it_stamps_an_uploaded_pdf_without_changing_page_count(): void
    {
        require_once base_path('vendor/tecnickcom/tcpdf/tcpdf.php');
        require_once base_path('vendor/setasign/fpdi/src/autoload.php');

        $directory = storage_path('framework/testing/public-notice');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $sourcePath = $directory . '/source.pdf';
        $signedPath = $directory . '/signed.pdf';
        $source = new \TCPDF('P', 'mm', 'A4');
        $source->setPrintHeader(false);
        $source->setPrintFooter(false);
        $source->AddPage();
        $source->SetFont('helvetica', 'B', 18);
        $source->Write(10, 'PUBLIC NOTICE - KEEP ZIMBA CLEAN');
        file_put_contents($sourcePath, $source->Output('', 'S'));

        $output = app(PublicNoticeSigningService::class)->render(
            $sourcePath,
            'Council Secretary Test',
            new \DateTimeImmutable('2026-06-08'),
            User::dummySignatureData('Council Secretary Test')
        );
        file_put_contents($signedPath, $output);

        $this->assertStringStartsWith('%PDF-', $output);

        $reader = new \setasign\Fpdi\Tcpdf\Fpdi();
        $this->assertSame(1, $reader->setSourceFile($signedPath));

        @unlink($sourcePath);
        @unlink($signedPath);
    }
}
