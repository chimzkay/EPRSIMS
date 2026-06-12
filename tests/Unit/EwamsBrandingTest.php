<?php

namespace Tests\Unit;

use Tests\TestCase;

class EwamsBrandingTest extends TestCase
{
    public function test_supplied_logo_is_used_across_navigation_and_guest_pages(): void
    {
        $navigation = file_get_contents(
            resource_path('views/partials/navigation.blade.php')
        );
        $guest = file_get_contents(
            resource_path('views/layouts/guest.blade.php')
        );
        $welcome = file_get_contents(
            resource_path('views/welcome.blade.php')
        );

        foreach ([$navigation, $guest, $welcome] as $view) {
            $this->assertStringContainsString(
                'images/ewams/ewams-logo.png',
                $view
            );
        }

        $this->assertFileExists(
            public_path('images/ewams/ewams-logo.png')
        );
    }

    public function test_login_page_exposes_new_user_registration(): void
    {
        $login = file_get_contents(
            resource_path('views/auth/login.blade.php')
        );
        $welcome = file_get_contents(
            resource_path('views/welcome.blade.php')
        );

        $this->assertStringContainsString(
            'New User Registration',
            $login
        );
        $this->assertStringContainsString(
            "route('register')",
            $login
        );
        $this->assertStringContainsString(
            'New User Registration',
            $welcome
        );
        $this->assertStringNotContainsString(
            'Laravel v',
            $welcome
        );
        $this->assertStringNotContainsString(
            'laravel.com',
            $welcome
        );
        $this->assertStringContainsString(
            'Zimba Town Council',
            $welcome
        );
        $this->assertStringNotContainsString(
            'council request',
            mb_strtolower($welcome)
        );
        $this->assertStringNotContainsString(
            'council request',
            mb_strtolower($login)
        );
    }
}
