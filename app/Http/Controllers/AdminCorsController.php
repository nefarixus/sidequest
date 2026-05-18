<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminCorsController extends Controller
{
    /**
     * Настроить CORS на бакете Backblaze B2.
     * Вызывается один раз из админки (администратором).
     */
    public function setupB2Cors(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'admin') {
            return response()->json(['message' => 'Доступ запрещён.'], 403);
        }

        $keyId = env('B2_KEY_ID');
        $appKey = env('B2_APPLICATION_KEY');
        $bucketId = '8f423bf282a929e692ed021e';
        $allowedOrigin = env('FRONTEND_URL', 'https://sidequest-xi-seven.vercel.app');

        if (!$keyId || !$appKey) {
            return response()->json(['message' => 'B2 не настроен (B2_KEY_ID / B2_APPLICATION_KEY)'], 503);
        }

        try {
            // Шаг 1: Авторизация в B2
            $auth = Http::withBasicAuth($keyId, $appKey)
                ->get('https://api003.backblazeb2.com/b2api/v2/b2_authorize_account');

            if (!$auth->ok()) {
                Log::error('[B2Cors] Auth failed: ' . $auth->body());
                return response()->json([
                    'message' => 'Ошибка авторизации B2',
                    'error' => $auth->json()['message'] ?? $auth->body(),
                ], 500);
            }

            $authData = $auth->json();
            $apiUrl = $authData['apiUrl'];
            $token = $authData['authorizationToken'];

            // Шаг 2: Обновление CORS бакета
            $update = Http::withHeaders([
                'Authorization' => $token,
                'Content-Type' => 'application/json',
            ])->post($apiUrl . '/b2api/v2/b2_update_bucket', [
                'bucketId' => $bucketId,
                'corsRules' => [
                    [
                        'corsRuleName' => 'uploadFromVercel',
                        'allowedOrigins' => [$allowedOrigin],
                        'allowedOperations' => [
                            'b2_upload_file',
                            'b2_upload_part',
                            'b2_get_file_url',
                            'b2_download_file_by_name',
                        ],
                        'allowedHeaders' => ['*'],
                        'exposeHeaders' => ['Content-Length', 'Content-Type'],
                        'maxAgeSeconds' => 3600,
                    ],
                ],
            ]);

            if ($update->ok()) {
                Log::info('[B2Cors] CORS updated successfully');
                return response()->json([
                    'message' => '✅ CORS на бакете B2 настроен!',
                    'cors_rules' => $update->json()['corsRules'] ?? [],
                ]);
            } else {
                Log::error('[B2Cors] Update failed: ' . $update->body());
                return response()->json([
                    'message' => 'Ошибка обновления CORS',
                    'error' => $update->json()['message'] ?? $update->body(),
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error('[B2Cors] Exception: ' . $e->getMessage());
            return response()->json(['message' => 'Ошибка: ' . $e->getMessage()], 500);
        }
    }
}