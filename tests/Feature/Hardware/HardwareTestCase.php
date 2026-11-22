<?php

namespace Tests\Feature\Hardware;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * @deprecated hw_* cut over to store_* — see Tests\Feature\Store
 */
abstract class HardwareTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->markTestSkipped('Hardware module cut over to independent store_* tables.');
    }
}
