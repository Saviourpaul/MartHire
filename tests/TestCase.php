<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Password rules use ->uncompromised(), which calls the Have I Been
        // Pwned range API. Tests must not depend on a live third-party service:
        // answer with "no breaches" unless a test fakes it differently.
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
    }
}
