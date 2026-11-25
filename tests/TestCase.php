<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must never overwrite the real offline safety kit file.
        config(['safespace.offline_kit_path' => storage_path('framework/testing/safety-kit.html')]);
        @mkdir(storage_path('framework/testing'), 0777, true);
    }
}
