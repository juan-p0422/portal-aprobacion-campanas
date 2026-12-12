<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['db']->connection();
        $config = $connection->getConfig();

        if (! $app->environment('testing')
            || $connection->getDriverName() !== 'mysql'
            || $config['host'] !== '127.0.0.1'
            || (string) $config['port'] !== '3306'
            || $config['database'] !== 'portal_campanas_testing'
            || $config['username'] !== 'portal_tests') {
            throw new RuntimeException('Pruebas bloqueadas: usa solo portal_campanas_testing y portal_tests.');
        }

        $actual = $connection->selectOne('SELECT DATABASE() AS name, CURRENT_USER() AS account');
        if ($actual->name !== 'portal_campanas_testing' || $actual->account !== 'portal_tests@127.0.0.1') {
            throw new RuntimeException('Pruebas bloqueadas: el servidor resolvió otra base o cuenta.');
        }

        return $app;
    }
}
