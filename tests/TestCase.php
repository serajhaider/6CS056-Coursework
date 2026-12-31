<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $db = $app['db']->connection();
        if (! $app->environment('testing') || $app->configurationIsCached() || ! in_array([$db->getDriverName(), $db->getDatabaseName()], [['sqlite', ':memory:'], ['mysql', 'framewalk_test']], true)) {
            throw new \LogicException('Tests require an isolated framewalk_test database or in-memory SQLite.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
    }
}
