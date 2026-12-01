<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();
        $database = $connection->getDatabaseName();

        if (! app()->environment('testing')
            || $connection->getDriverName() !== 'sqlite'
            || $database !== ':memory:') {
            throw new RuntimeException(
                'Las pruebas deben ejecutarse exclusivamente sobre SQLite en memoria. Se bloqueó una conexión a una base real.'
            );
        }
    }
}
