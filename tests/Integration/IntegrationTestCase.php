<?php

namespace Tests\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class IntegrationTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->shouldSkipIntegrationTests()) {
            $this->markTestSkipped('Integration tests require running Docker containers');
        }
    }

    protected function shouldSkipIntegrationTests(): bool
    {
        return env('RUN_INTEGRATION_TESTS') !== 'true';
    }
}
