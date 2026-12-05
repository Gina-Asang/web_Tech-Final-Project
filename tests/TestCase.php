<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Fail before a test proceeds if PHPUnit is not targeting the approved
     * MySQL database. This protects the application data from accidental
     * changes to the test connection or an inherited database URL.
     */
    protected function setUp(): void
    {
        $environmentValue = static function (string $key) {
            return $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        };

        if (
            $environmentValue('DB_CONNECTION') !== 'mysql'
            || $environmentValue('DB_DATABASE') !== 'skillconnect_db'
            || ($environmentValue('DB_URL') !== false && $environmentValue('DB_URL') !== '')
        ) {
            throw new \LogicException(
                'Tests may only use the MySQL connection to the skillconnect_db database.'
            );
        }

        parent::setUp();
    }

    /**
     * Verify Laravel's resolved database configuration after the application
     * boots, but before Laravel initializes any test traits or transactions.
     */
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");
        $databaseUrl = config('database.connections.mysql.url');

        if ($connection !== 'mysql' || $database !== 'skillconnect_db' || filled($databaseUrl)) {
            throw new \LogicException(
                'Tests may only use the MySQL connection to the skillconnect_db database.'
            );
        }

        return parent::setUpTraits();
    }
}
