<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class ReadinessTest extends TestCase
{
    public function test_readiness_only_reports_availability_after_querying_database(): void
    {
        DB::shouldReceive('select')->once()->with('SELECT 1')->andReturn([(object) ['1' => 1]]);
        $this->getJson('/api/ready')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_database_error_returns_503_without_exception_details(): void
    {
        DB::shouldReceive('select')->once()->with('SELECT 1')->andThrow(new PDOException('Private connection details'));
        $this->getJson('/api/ready')->assertStatus(503)->assertExactJson(['status' => 'unavailable']);
    }
}
