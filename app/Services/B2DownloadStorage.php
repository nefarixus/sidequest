<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class B2DownloadStorage
{
    public const KEY_PREFIX = 'product-downloads/';

    public static function isEnabled(): bool
    {
        $c = Config::get('services.b2');

        return (bool) (
            ($c['key_id'] ?? null)
            && ($c['application_key'] ?? null)
            && ($c['bucket'] ?? null)
            && ($c['endpoint'] ?? null)
        );
    }

    private static function authorize(): ?array
    {
        $keyId = Config::get('services.b2.key_id');
        $appKey = Config::get('services.b2.application_key');

        try {
            $response = Http::withBasicAuth($keyId, $appKey)
                ->timeout(15)
                ->get('https://api003.backblazeb2.com/b2api/v2/b2_authorize_account');

            if (!$response->ok()) {
                Log::error('[B2] Auth failed: ' . $response->body());
                return null;
            }

            $data = $response->json();
            return [
                'authorizationToken' => $data['authorizationToken'],
                'apiUrl' => $data['apiUrl'],
                'downloadUrl' => $data['downloadUrl'],
            ];
        } catch (\Exception $e) {
            Log::error('[B2] Auth exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Публичный метод для получения авторизации B2.
     */
    public static function getAuthorization(): ?array
    {
        return self::authorize();
    }

    private static function getUploadUrl(string $apiUrl, string $authToken): ?array
    {
        $bucketId = '8f423bf282a929e692ed021e';

        try {
            $response = Http::withHeaders([
                'Authorization' => $authToken,
            ])->timeout(15)
                ->post($apiUrl . '/b2api/v2/b2_get_upload_url', [
                    'bucketId' => $bucketId,
                ]);

            if (!$response->ok()) {
                Log::error('[B2] GetUploadUrl failed: ' . $response->body());
                return null;
            }

            $data = $response->json();
            return [
                'uploadUrl' => $data['uploadUrl'],
                'authorizationToken' => $data['authorizationToken'],
            ];
        } catch (\Exception $e) {
            Log::error('[B2] GetUploadUrl exception: ' . $e->getMessage());
            return null;
        }
    }

    public static function upload(string $key, string $sourcePath, string $contentType = 'application/octet-stream'): bool
    {
        if (!file_exists($sourcePath)) {
            Log::error('[B2] File not found: ' . $sourcePath);
            return false;
        }

        $auth = self::authorize();
        if (!$auth) return false;

        $uploadInfo = self::getUploadUrl($auth['apiUrl'], $auth['authorizationToken']);
        if (!$uploadInfo) return false;

        try {
            $fileContent = file_get_contents($sourcePath);
            if ($fileContent === false) {
                Log::error('[B2] Cannot read file: ' . $sourcePath);
                return false;
            }

            $sha1 = sha1($fileContent);

            $response = Http::withHeaders([
                'Authorization' => $uploadInfo['authorizationToken'],
                'X-Bz-File-Name' => urlencode($key),
                'Content-Type' => $contentType,
                'X-Bz-Content-Sha1' => $sha1,
                'Content-Length' => strlen($fileContent),
            ])->timeout(300)
                ->withBody($fileContent, $contentType)
                ->post($uploadInfo['uploadUrl']);

            if ($response->ok()) {
                Log::info('[B2] Upload success: ' . $key);
                return true;
            } else {
                Log::error('[B2] Upload failed: ' . $response->status() . ' ' . $response->body());
                return false;
            }
        } catch (\Exception $e) {
            Log::error('[B2] Upload exception: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Генерирует прямую download URL через B2 API (без S3 SDK).
     * Кодируем ключ точно так же как при загрузке: urlencode($key).
     */
    public static function presignGet(string $key, string $attachmentFilename, int $ttlSeconds = 3600): string
    {
        $auth = self::authorize();
        if (!$auth) return '';

        // Кодируем точно так же как при загрузке
        $encodedKey = urlencode($key);

        try {
            // Используем b2_get_download_authorization для получения временного токена
            $response = Http::withHeaders([
                'Authorization' => $auth['authorizationToken'],
            ])->timeout(15)
                ->post($auth['apiUrl'] . '/b2api/v2/b2_get_download_authorization', [
                    'bucketId' => '8f423bf282a929e692ed021e',
                    'fileNamePrefix' => $key,
                    'validDurationInSeconds' => max(60, $ttlSeconds),
                ]);

            if (!$response->ok()) {
                Log::error('[B2] GetDownloadAuth failed: ' . $response->body());
                // Fallback: используем API токен (может не сработать для private bucket)
                return $auth['downloadUrl'] . '/file/sidequestproto/' . $encodedKey . '?Authorization=' . urlencode($auth['authorizationToken']);
            }

            $data = $response->json();
            return $auth['downloadUrl'] . '/file/sidequestproto/' . $encodedKey . '?Authorization=' . urlencode($data['authorizationToken']);
        } catch (\Exception $e) {
            Log::error('[B2] presignGet exception: ' . $e->getMessage());
            return $auth['downloadUrl'] . '/file/sidequestproto/' . $encodedKey;
        }
    }

    /**
     * presignPut — больше не используется, т.к. загрузка через сервер.
     */
    public static function presignPut(string $key, ?string $contentType = null, int $ttlSeconds = 1200): array
    {
        return ['url' => '', 'headers' => []];
    }

    public static function head(string $key): ?array
    {
        $auth = self::authorize();
        if (!$auth) return null;

        try {
            $response = Http::withHeaders([
                'Authorization' => $auth['authorizationToken'],
            ])->timeout(15)
                ->post($auth['apiUrl'] . '/b2api/v2/b2_list_file_names', [
                    'bucketId' => '8f423bf282a929e692ed021e',
                    'prefix' => $key,
                    'maxFileCount' => 1,
                ]);

            if (!$response->ok()) return null;

            $files = $response->json()['files'] ?? [];
            $encodedKey = urlencode($key);
            foreach ($files as $file) {
                // Сравниваем с закодированным именем (как хранится в B2)
                if ($file['fileName'] === $encodedKey || $file['fileName'] === $key) {
                    return [
                        'ContentLength' => $file['size'] ?? 0,
                        'ContentType' => $file['contentType'] ?? 'application/octet-stream',
                    ];
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('[B2] Head exception: ' . $e->getMessage());
            return null;
        }
    }

    public static function isValidKey(string $key): bool
    {
        if (!str_starts_with($key, self::KEY_PREFIX)) return false;
        if (strlen($key) > 384 || str_contains($key, '..')) return false;
        return (bool) preg_match('#^product-downloads/[a-zA-Z0-9._-]+$#', $key);
    }
}