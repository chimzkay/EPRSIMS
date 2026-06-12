<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class AllowedAttachment implements ValidationRule
{
    private const OFFICE_OPEN_XML = ['docx', 'xlsx'];

    private const OFFICE_LEGACY = ['doc', 'xls'];

    public function __construct(
        private readonly array $allowedExtensions = [
            'pdf',
            'doc',
            'docx',
            'xls',
            'xlsx',
        ]
    ) {
    }

    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('The :attribute must be a valid uploaded file.');

            return;
        }

        $extension = mb_strtolower($value->getClientOriginalExtension());

        if (! in_array($extension, $this->allowedExtensions, true)) {
            $fail(
                'The :attribute must be a PDF, Word, Excel, JPG, or PNG file.'
            );

            return;
        }

        $header = file_get_contents($value->getRealPath(), false, null, 0, 16);

        if (! $this->matchesSignature($extension, (string) $header)) {
            $fail(
                'The :attribute extension does not match its file contents.'
            );
        }
    }

    private function matchesSignature(string $extension, string $header): bool
    {
        return match ($extension) {
            'pdf' => str_starts_with($header, '%PDF-'),
            'jpg', 'jpeg' => str_starts_with($header, "\xFF\xD8\xFF"),
            'png' => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
            default => $this->matchesOfficeSignature($extension, $header),
        };
    }

    private function matchesOfficeSignature(
        string $extension,
        string $header
    ): bool {
        if (in_array($extension, self::OFFICE_OPEN_XML, true)) {
            return str_starts_with($header, "PK\x03\x04")
                || str_starts_with($header, "PK\x05\x06")
                || str_starts_with($header, "PK\x07\x08");
        }

        if (in_array($extension, self::OFFICE_LEGACY, true)) {
            return str_starts_with(
                $header,
                "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1"
            );
        }

        return false;
    }
}
