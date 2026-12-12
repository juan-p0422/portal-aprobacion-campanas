<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDOException;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1');

            return response()->json([
                'status' => 'ok',
                'database' => 'connected',
                'message' => 'Laravel y la base de datos están conectados.',
            ]);
        } catch (QueryException|PDOException $exception) {
            return response()->json([
                'status' => 'error',
                'database' => 'unavailable',
                'message' => 'No se pudo conectar con la base de datos.',
            ], 503);
        }
    }
}
