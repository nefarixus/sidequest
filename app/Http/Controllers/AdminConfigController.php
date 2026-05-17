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

        // Читаем config/services.php напрямую из файла (без кеша)
        $servicesConfigPath = config_path('services.php');
        $servicesFileContent = null;
        if (file_exists($servicesConfigPath)) {
            $servicesFileContent = file_get_contents($servicesConfigPath);
            // Покажем только первые 60 строк
            $lines = explode("\n", $servicesFileContent);
            $servicesFileContent = implode("\n", array_slice($lines, 0, 60));
        }

        // Проверим все секции services.*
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
        
        $appEnv = env('APP_ENV');
        $appKey = env('APP_KEY');
        $dbHost = env('DB_HOST');

        return response()->json([
            'is_enabled' => \App\Services\B2DownloadStorage::isEnabled(),
            'config_file_path' => $servicesConfigPath,
            'config_file_exists' => file_exists($servicesConfigPath),
            'all_config_services_keys' => $allServicesKeys,
            'has_b2_section' => in_array('b2', $allServicesKeys),
            'config_services_b2' => [
                'key_id' => $masked($b2FromConfig['key_id'] ?? null),
                'application_key' => $masked($b2FromConfig['application_key'] ?? null),
                'bucket' => $b2FromConfig['bucket'] ?? null,
                'region' => $b2FromConfig['region'] ?? null,
                'endpoint' => $b2FromConfig['endpoint'] ?? null,
            ],
            'env_function' => [
                'B2_KEY_ID' => $masked($envFuncResults['B2_KEY_ID']),
                'B2_APPLICATION_KEY' => $masked($envFuncResults['B2_APPLICATION_KEY']),
                'B2_BUCKET' => $envFuncResults['B2_BUCKET'],
                'B2_REGION' => $envFuncResults['B2_REGION'],
                'B2_ENDPOINT' => $envFuncResults['B2_ENDPOINT'],
                'APP_ENV' => $appEnv,
                'APP_KEY_SET' => $appKey ? 'yes' : 'no',
                'DB_HOST' => $dbHost,
            ],
            'services_file_preview' => $servicesFileContent,
            'aws_sdk_installed' => true,
            'php_version' => phpversion(),
        ]);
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