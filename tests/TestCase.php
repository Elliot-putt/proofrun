<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Cached config ignores phpunit.xml, so the tests would wipe the real database. */
    protected function setUpTraits()
    {
        if ($this->app->configurationIsCached() || config('database.connections.'.config('database.default').'.database') !== ':memory:') {
            throw new RuntimeException('Refusing to run tests against a real database. Run `php artisan config:clear` first.');
        }

        return parent::setUpTraits();
    }
}
