<?php

namespace Merq\DataTable\Tests;

use Inertia\ServiceProvider as InertiaServiceProvider;
use Laravel\Scout\ScoutServiceProvider;
use Merq\DataTable\DataTableServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [DataTableServiceProvider::class, InertiaServiceProvider::class, ScoutServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
    }
}
