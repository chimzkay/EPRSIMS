<?php

namespace App\Services;

use App\Models\ApprovalAction;
use App\Models\Attachment;
use App\Models\Memo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PublicNoticeSigningService
{
    public function sourceAttachment(Memo $memo): ?Attachment
    {
        return $memo->attachments()
            ->where('document_category', 'supporting_document')
            ->get()
            ->first(fn (Attachment $attachment) =>
                mb_strtolower(pathinfo(
                    $attachment->file_name,
                    PATHINFO_EXTENSION
                )) === 'pdf');
    }

    public function signedAttachment(Memo $memo): ?Attachment
    {
        return $memo->attachments()
            ->where('document_category', 'approved_public_notice')
            ->latest('id')
            ->first();
    }

    public function sign(
        Memo $memo,
        ApprovalAction $secretaryApproval
    ): Attachment {
        $source = $this->sourceAttachment($memo);

        if (! $source) {
            throw ValidationException::withMessages([
                'attachment' => 'A Public Notice must include an uploaded PDF before the Council Secretary can approve and stamp it.',
            ]);
        }

        $sourcePath = Storage::disk('public')->path($source->file_path);
        try {
            $output = $this->render(
                $sourcePath,
                $secretaryApproval->actionUser?->name ?? 'Council Secretary',
                $secretaryApproval->stamp_applied_at ?? now(),
                $secretaryApproval->signature_data
            );
        } catch (\Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'attachment' => 'The uploaded Public Notice PDF could not be signed. Ensure it is a valid, unlocked PDF document.',
            ]);
        }
        $path = 'attachments/memos/approved/'
            . $memo->id
            . '/public-notice-approved.pdf';

        Storage::disk('public')->put($path, $output);

        return Attachment::updateOrCreate(
            [
                'module_type' => 'memo',
                'module_id' => $memo->id,
                'document_category' => 'approved_public_notice',
            ],
            [
                'file_name' => $memo->memo_number
                    . '_APPROVED_PUBLIC_NOTICE.pdf',
                'file_path' => $path,
                'file_type' => 'application/pdf',
                'file_size' => strlen($output),
                'uploaded_by' => $secretaryApproval->user_id,
                'is_mandatory' => true,
            ]
        );
    }

    public function render(
        string $sourcePath,
        string $secretaryName,
        \DateTimeInterface $approvedAt,
        ?string $signatureData = null
    ): string {
        $this->loadPdfEngine();

        $pdf = new \setasign\Fpdi\Tcpdf\Fpdi();
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false);

        $pageCount = $pdf->setSourceFile($sourcePath);

        for ($page = 1; $page <= $pageCount; $page++) {
            $template = $pdf->importPage($page);
            $size = $pdf->getTemplateSize($template);
            $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

            $pdf->AddPage(
                $orientation,
                [$size['width'], $size['height']]
            );
            $pdf->useTemplate($template);

            if ($page === $pageCount) {
                $this->applySignatureAndStamp(
                    $pdf,
                    $size['width'],
                    $size['height'],
                    $secretaryName,
                    $approvedAt,
                    $signatureData
                );
            }
        }

        return $pdf->Output('', 'S');
    }

    private function applySignatureAndStamp(
        \TCPDF $pdf,
        float $pageWidth,
        float $pageHeight,
        string $secretaryName,
        \DateTimeInterface $approvedAt,
        ?string $signatureData
    ): void {
        $boxWidth = min(78.0, $pageWidth - 20);
        $boxHeight = 52.0;
        $x = max(10.0, $pageWidth - $boxWidth - 12);
        $y = max(10.0, $pageHeight - $boxHeight - 12);

        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetDrawColor(19, 63, 158);
        $pdf->SetTextColor(19, 63, 158);
        $pdf->SetLineWidth(0.8);
        $pdf->RoundedRect($x, $y, $boxWidth, $boxHeight, 4, '1111', 'DF');

        if (! $this->applySignatureImage(
            $pdf,
            $signatureData,
            $x + 12,
            $y + 3,
            $boxWidth - 24,
            11
        )) {
            $pdf->SetFont('times', 'BI', 13);
            $pdf->SetXY($x + 4, $y + 5);
            $pdf->Cell($boxWidth - 8, 7, $secretaryName, 0, 1, 'C');
        }

        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetTextColor(19, 63, 158);
        $pdf->SetXY($x + 4, $y + 15);
        $pdf->Cell($boxWidth - 8, 5, $secretaryName, 0, 1, 'C');

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->SetX($x + 4);
        $pdf->Cell(
            $boxWidth - 8,
            5,
            'APPROVED BY: COUNCIL SECRETARY',
            0,
            1,
            'C'
        );

        $pdf->SetDrawColor(200, 30, 30);
        $pdf->SetTextColor(200, 30, 30);
        $pdf->SetLineWidth(0.6);
        $pdf->Rect($x + 8, $y + 27, $boxWidth - 16, 11);
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetXY($x + 8, $y + 29);
        $pdf->Cell(
            $boxWidth - 16,
            7,
            strtoupper($approvedAt->format('d M Y')),
            0,
            1,
            'C'
        );

        $pdf->SetTextColor(19, 63, 158);
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->SetXY($x + 4, $y + 42);
        $pdf->Cell(
            $boxWidth - 8,
            5,
            'ZIMBA TOWN COUNCIL',
            0,
            1,
            'C'
        );
    }

    private function applySignatureImage(
        \TCPDF $pdf,
        ?string $signatureData,
        float $x,
        float $y,
        float $width,
        float $height
    ): bool {
        if (! $signatureData || ! preg_match(
            '/^data:image\/(png|svg\+xml);base64,(.+)$/s',
            $signatureData,
            $matches
        )) {
            return false;
        }

        $image = base64_decode($matches[2], true);
        if ($image === false || $image === '') {
            return false;
        }

        try {
            if ($matches[1] === 'png') {
                $pdf->Image(
                    '@' . $image,
                    $x,
                    $y,
                    $width,
                    $height,
                    'PNG',
                    '',
                    '',
                    false,
                    300,
                    '',
                    false,
                    false,
                    0,
                    true
                );
            } else {
                $pdf->ImageSVG(
                    '@' . $image,
                    $x,
                    $y,
                    $width,
                    $height,
                    '',
                    '',
                    '',
                    0,
                    false
                );
            }
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    private function loadPdfEngine(): void
    {
        require_once base_path('vendor/tecnickcom/tcpdf/tcpdf.php');
        require_once base_path('vendor/setasign/fpdi/src/autoload.php');
    }
}
