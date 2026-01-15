<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Traits\InteractsWithTenancy;

abstract class TestCase extends BaseTestCase
{
    use InteractsWithTenancy;

    protected function setUp(): void
    {
        parent::setUp();

        // Enable tenant scoping in tests (important for multi-tenancy tests)
        config(['multitenancy.tenant_scope_in_console' => true]);

        // Clear any tenant context between tests
        $this->clearTenantContext();
    }

    protected function tearDown(): void
    {
        // Clean up tenant context after each test
        $this->clearTenantContext();

        parent::tearDown();
    }
}
