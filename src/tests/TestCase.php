<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Bypass Vite manifest lookup in PHPUnit so tests work on fresh clones & CI
        // (Vite compilation is verified separately by the frontend-build CI job).
        $this->withoutVite();
    }

    public function createApplication(): Application
    {
        // Always isolate tests to in-memory SQLite even when Docker sets DB_CONNECTION=mariadb
        foreach (['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        return $app;
    }
}
