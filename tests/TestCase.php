<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        $tempViewDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cargotrace_testing_views';
        if (!is_dir($tempViewDir)) {
            @mkdir($tempViewDir, 0777, true);
        }
        config(['view.compiled' => $tempViewDir]);
    }
}
