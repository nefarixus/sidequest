<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminConfigController extends Controller
{
    /**
     * Проверить состояние B2 конфигурации — глубокая диагностика
     * Доступен всем без авторизации (публичный)
     */
    public function publicCheckB2Config()
    {
        $b2FromConfig = config('services.b2');
        $allServicesKeys = array_keys(config('services') ?? []);
        
        $envFuncResults = [
            'B2_KEY_ID' => env('B2_KEY_ID'),
            'B2_APPLICATION_KEY' => env('B2_APPLICATION_KEY'),
            'B2_BUCKET' => env('B2_BUCKET'),
            'B2_REGION' => env('B2_REGION'),
            'B2_ENDPOINT' => env('B2_ENDPOINT'),
        ];
        
        $masked = function($val) {
            if (!$val) return null;
            if (strlen($val) > 8) return substr($val, 0, 4) . '...' . substr($val, -4);
            return $val;
        };

        return response()->json([
            'is_enabled' => \App\Services\B2DownloadStorage::isEnabled(),
            'config_services_b2' => [
                'key_id' => $masked($b2FromConfig['key_id'] ?? null),
                'application_key' => $masked($b2FromConfig['application_key'] ?? null),
                'bucket' => $b2FromConfig['bucket'] ?? null,
                'region' => $b2FromConfig['region'] ?? null,
                'endpoint' => $b2FromConfig['endpoint'] ?? null,
            ],
            'aws_sdk_installed' => true,
            'php_version' => phpversion(),
        ]);
    }

    /**
     * Установить CORS на Backblaze B2 bucket через S3 SDK
     * Только для админа
     */
    public function setB2Cors(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'admin') {
            abort(403, 'Доступ запрещён. Требуются права администратора.');
        }

        if (! \App\Services\B2DownloadStorage::isEnabled()) {
            return response()->json(['message' => 'B2 не настроен.'], 503);
        }

        try {
            $client = \App\Services\B2DownloadStorage::client();
            $bucket = config('services.b2.bucket');

            // CORS конфигурация для S3-совместимого API
            $corsConfig = [
                'CORSRules' => [
                    [
                        'AllowedOrigins' => [
                            'https://sidequest-xi-seven.vercel.app',
                            'http://localhost:5173',
                            'http://127.0.0.1:5173',
                        ],
                        'AllowedMethods' => ['PUT', 'POST', 'GET', 'HEAD', 'DELETE'],
                        'AllowedHeaders' => ['*'],
                        'ExposeHeaders' => [
                            'x-amz-request-id',
                            'x-amz-id-2',
                            'Content-Length',
                            'Content-Type',
                        ],
                        'MaxAgeSeconds' => 3600,
                    ],
                ],
            ];

            $client->putBucketCors([
                'Bucket' => $bucket,
                'CORSConfiguration' => $corsConfig,
            ]);

            Log::info('[B2] CORS configured on bucket: ' . $bucket);

            return response()->json([
                'message' => 'CORS успешно настроен на бакете ' . $bucket,
            ]);
        } catch (\Exception $e) {
            Log::error('[B2] Failed to set CORS: ' . $e->getMessage());
            
            // Если S3 SDK не поддерживает CORS для B2, показываем инструкцию
            return response()->json([
                'message' => 'Не удалось настроить CORS через S3 SDK: ' . $e->getMessage(),
                'manual_steps' => [
                    '1. Открой панель Backblaze B2: https://secure.backblaze.com/b2_buckets.htm',
                    '2. Выбери бакет: ' . $bucket,
                    '3. Нажми "Bucket Settings" → "CORS Rules"',
                    '4. Установи правило:',
                    '   - Allowed Origins: https://sidequest-xi-seven.vercel.app',
                    '   - Allowed Operations: b2-upload-file, b2-upload-part, b2-get-file-url',
                    '   - Allowed Headers: *',
                    '   - Max Age: 3600',
                ],
            ]);
        }
    }

    /**
     * Очистить кеш конфига Laravel — только для админа
     */
    public function clearConfig(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'admin') {
            abort(403, 'Доступ запрещён. Требуются права администратора.');
        }

        try {
            \Illuminate\Support\Facades\Artisan::call('config:clear');
            \Illuminate\Support\Facades\Artisan::call('cache:clear');
            \Illuminate\Support\Facades\Artisan::call('optimize:clear');
            
            $output = \Illuminate\Support\Facades\Artisan::output();
            
            Log::info('[Admin] Config cache cleared by admin: ' . $user->login);
            
            return response()->json([
                'message' => 'Кеш конфига очищен.',
                'output' => $output,
            ]);
        } catch (\Exception $e) {
            Log::error('[Admin] Failed to clear config: ' . $e->getMessage());
            
            try {
                $configCache = base_path('bootstrap/cache/config.php');
                if (file_exists($configCache)) unlink($configCache);
                $packagesCache = base_path('bootstrap/cache/packages.php');
                if (file_exists($packagesCache)) unlink($packagesCache);
                $servicesCache = base_path('bootstrap/cache/services.php');
                if (file_exists($servicesCache)) unlink($servicesCache);
                
                return response()->json([
                    'message' => 'Файлы кеша удалены вручную.',
                    'manual_fallback' => true,
                ]);
            } catch (\Exception $e2) {
                return response()->json([
                    'message' => 'Ошибка: ' . $e->getMessage(),
                ], 500);
            }
        }
    }
}