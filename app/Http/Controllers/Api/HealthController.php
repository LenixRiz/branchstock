<?php

namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;

class HealthController
{
    public function index(): JsonResponse
    {
        try {
            DB::connection('pgsql')->getPdo();
            return response()->json([
                'status' => 'success',
                'data' => 'Database connection is healthy.'
            ], 200);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'data' => 'Database connection is not healthy.',
                ...(config('app.debug') ? ['error' => $e->getMessage()] : []),
            ], 503);
        } finally {
            DB::disconnect('pgsql');
        }
    }
}
