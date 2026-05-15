<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HealthController extends Controller
{
    public function show()
    {
        try {
            DB::connection()->getPdo();
            $hasUsers = Schema::hasTable('users');
            $hasPoints = $hasUsers && Schema::hasColumn('users', 'points_balance');
            $hasTokens = Schema::hasTable('personal_access_tokens');

            return response()->json([
                'ok' => true,
                'db' => true,
                'users_table' => $hasUsers,
                'points_balance_column' => $hasPoints,
                'personal_access_tokens_table' => $hasTokens,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
