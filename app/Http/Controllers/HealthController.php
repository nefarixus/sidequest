<?php

namespace App\Http\Controllers;

use App\Services\B2DownloadStorage;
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

            $b2Enabled = B2DownloadStorage::isEnabled();

            return response()->json([
                'ok' => true,
                'db' => true,
                'users_table' => $hasUsers,
                'points_balance_column' => $hasPoints,
                'personal_access_tokens_table' => $hasTokens,
                'b2' => [
                    'enabled' => $b2Enabled,
                    'key_set' => env('B2_KEY_ID') ? true : false,
                    'app_key_set' => env('B2_APPLICATION_KEY') ? true : false,
                    'bucket_set' => env('B2_BUCKET') ? true : false,
                    'endpoint_set' => env('B2_ENDPOINT') ? true : false,
                    'bucket' => env('B2_BUCKET'),
                    'region' => env('B2_REGION'),
                    'endpoint' => env('B2_ENDPOINT'),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}