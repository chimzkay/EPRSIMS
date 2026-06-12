<?php

namespace Tests\Unit;

use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use ReflectionMethod;
use Tests\TestCase;

class LogoutCsrfExemptionTest extends TestCase
{
    public function test_logout_is_available_after_the_session_token_expires(): void
    {
        $middleware = app(VerifyCsrfToken::class);
        $method = new ReflectionMethod($middleware, 'inExceptArray');
        $method->setAccessible(true);

        $this->assertTrue(
            $method->invoke(
                $middleware,
                Request::create('/logout', 'POST')
            )
        );

        $this->assertFalse(
            $method->invoke(
                $middleware,
                Request::create('/memos', 'POST')
            )
        );
    }
}
