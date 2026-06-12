<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserDummySignatureTest extends TestCase
{
    public function test_dummy_signature_is_an_svg_data_image_with_the_user_name(): void
    {
        $signature = User::dummySignatureData('Kelvin Kawina');

        $this->assertStringStartsWith(
            'data:image/svg+xml;base64,',
            $signature
        );

        $svg = base64_decode(
            str_replace('data:image/svg+xml;base64,', '', $signature),
            true
        );

        $this->assertIsString($svg);
        $this->assertStringContainsString('Kelvin Kawina', $svg);
        $this->assertStringContainsString('<svg', $svg);
    }
}
