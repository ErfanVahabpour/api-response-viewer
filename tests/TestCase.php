<?php

namespace EFive\ApiResponseViewer\Tests;

use EFive\ApiResponseViewer\ApiResponseViewerServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [ApiResponseViewerServiceProvider::class];
    }
}
