<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_returns_success_when_database_responds(): void
    {
        DB::shouldReceive('select')->once()->with('SELECT 1')->andReturn([(object) ['result' => 1]]);

        $this->getJson('/api/health')->assertOk()->assertExactJson([
            'status' => 'ok',
            'database' => 'connected',
            'message' => 'Laravel y la base de datos están conectados.',
        ]);
    }

    public function test_health_hides_database_details_when_connection_fails(): void
    {
        DB::shouldReceive('select')->once()->with('SELECT 1')
            ->andThrow(new PDOException('password=secret host=private'));

        $this->getJson('/api/health')->assertStatus(503)->assertExactJson([
            'status' => 'error',
            'database' => 'unavailable',
            'message' => 'No se pudo conectar con la base de datos.',
        ]);
    }
}
