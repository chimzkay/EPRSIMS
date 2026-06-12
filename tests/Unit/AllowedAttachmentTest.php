<?php

namespace Tests\Unit;

use App\Rules\AllowedAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class AllowedAttachmentTest extends TestCase
{
    public function test_docx_is_accepted_when_php_detects_it_as_a_zip(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'supporting-document.docx',
            "PK\x03\x04" . str_repeat('A', 100)
        );

        $validator = Validator::make(
            ['attachment' => $file],
            ['attachment' => ['file', new AllowedAttachment()]]
        );

        $this->assertTrue($validator->passes());
    }

    public function test_renamed_non_office_file_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'not-a-document.docx',
            'plain text content'
        );

        $validator = Validator::make(
            ['attachment' => $file],
            ['attachment' => ['file', new AllowedAttachment()]]
        );

        $this->assertTrue($validator->fails());
    }
}
