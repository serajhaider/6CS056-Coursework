<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        if (! $app->environment('testing') || $app->configurationIsCached() || $app['config']['mail.default'] !== 'array') {
            throw new LogicException('Tests require uncached testing configuration and in-memory mail.');
        }

        $db = $app['db']->connection();
        if ($db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:') {
            return $app;
        }

        if ($db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== 'framewalk_testing'
            || $db->selectOne('SELECT DATABASE() AS db', [], false)->db !== 'framewalk_testing') {
            throw new LogicException('Tests require an isolated framewalk_testing database or in-memory SQLite.');
        }

        // The concurrency test needs committed fixtures and must never reuse existing records.
        foreach (['users', 'categories', 'locations'] as $table) {
            if ($db->getSchemaBuilder()->hasTable($table) && $db->table($table)->exists()) {
                throw new LogicException('Use an empty framewalk_testing schema without application data.');
            }
        }

        return $app;
    }

    protected function migrateDatabases(): void
    {
        // Apply pending migrations only. Laravel rolls back each ordinary test transaction.
        if (Artisan::call('migrate', ['--no-interaction' => true]) !== 0) {
            throw new LogicException('Could not migrate the isolated test database.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
    }
}
