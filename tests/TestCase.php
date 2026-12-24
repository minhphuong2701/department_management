<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\TestingDatabaseGuard;

abstract class TestCase extends BaseTestCase
{
    /**
     * Fail-fast guard executed after application bootstrap and strictly BEFORE
     * RefreshDatabase, DatabaseMigrations, or any destructive database trait runs.
     *
     * @return array<class-string, class-string>
     */
    protected function setUpTraits()
    {
        TestingDatabaseGuard::assertCurrentApplicationIsSafe($this->app);

        return parent::setUpTraits();
    }
}
