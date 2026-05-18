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
     * Получает download authorization токен через b2_get_download_authorization API.
     */
    private static function getDownloadAuthorization(string $fileNamePrefix, int $ttlSeconds = 3600): ?string
    {
        $auth = self::authorize();
        if (!$auth) {
            Log::error('[B2] getDownloadAuthorization: auth failed');
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $auth['authorizationToken'],
            ])->timeout(15)
                ->post($auth['apiUrl'] . '/b2api/v2/b2_get_download_authorization', [
                    'bucketId' => '8f423bf282a929e692ed021e',
                    'fileNamePrefix' => $fileNamePrefix,
                    'validDurationInSeconds' => $ttlSeconds,
                ]);

            if (!$response->ok()) {
                Log::error('[B2] getDownloadAuthorization failed: ' . $response->status() . ' ' . $response->body());
                return null;
            }

            $data = $response->json();
            $downloadToken = $data['authorizationToken'] ?? null;

            if (!$downloadToken) {
                Log::error('[B2] getDownloadAuthorization: no token in response');
                return null;
            }

            Log::info('[B2] getDownloadAuthorization: token received for prefix=' . $fileNamePrefix);
            return $downloadToken;
        } catch (\Exception $e) {
            Log::error('[B2] getDownloadAuthorization exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Генерирует прямую download URL через B2 API.
     * Используем специальный download authorization токен.
     * @deprecated Используйте getDownloadData() для передачи токена в заголовке
     */
    public static function presignGet(string $key, string $attachmentFilename, int $ttlSeconds = 3600): string
    {
        $data = self::getDownloadData($key, $ttlSeconds);
        if (empty($data['url'])) {
            return '';
        }
        return $data['url'] . '?Authorization=' . urlencode($data['token']);
    }

    /**
     * Возвращает URL для скачивания и токен отдельно.
     * Токен должен передаваться в заголовке Authorization при запросе.
     */
    public static function getDownloadData(string $key, int $ttlSeconds = 3600): array
    {
        $downloadToken = self::getDownloadAuthorization(self::KEY_PREFIX, $ttlSeconds);

        if (!$downloadToken) {
            Log::error('[B2] getDownloadData: download authorization failed');
            return ['url' => '', 'token' => ''];
        }

        $auth = self::authorize();
        if (!$auth) {
            Log::error('[B2] getDownloadData: auth failed');
            return ['url' => '', 'token' => ''];
        }

        $encodedKey = implode('/', array_map('rawurlencode', explode('/', $key)));
        $downloadUrl = $auth['downloadUrl'] . '/file/sidequestproto/' . $encodedKey;

        Log::info('[B2] getDownloadData: url=' . substr($downloadUrl, 0, 100) . ' token_len=' . strlen($downloadToken));

        return ['url' => $downloadUrl, 'token' => $downloadToken];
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
        if (!$auth) {
            Log::error('[B2] head: auth failed');
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $auth['authorizationToken'],
            ])->timeout(15)
                ->post($auth['apiUrl'] . '/b2api/v2/b2_list_file_names', [
                    'bucketId' => '8f423bf282a929e692ed021e',
                    'prefix' => $key,
                    'maxFileCount' => 10,
                ]);

            if (!$response->ok()) {
                Log::error('[B2] head: list failed status=' . $response->status() . ' body=' . $response->body());
                return null;
            }

            $data = $response->json();
            $files = $data['files'] ?? [];
            
            Log::info('[B2] head: searching for key=' . $key . ' found=' . count($files) . ' files');
            foreach ($files as $i => $file) {
                Log::info('[B2] head: file[' . $i . '] name=' . ($file['fileName'] ?? 'null') . ' size=' . ($file['size'] ?? 'null'));
            }
            
            // Сравниваем с оригинальным ключом (B2 хранит имена как есть, без urlencode)
            foreach ($files as $file) {
                $fileName = $file['fileName'] ?? '';
                if ($fileName === $key) {
                    Log::info('[B2] head: MATCH found=' . $fileName);
                    return [
                        'ContentLength' => $file['size'] ?? 0,
                        'ContentType' => $file['contentType'] ?? 'application/octet-stream',
                    ];
                }
            }

            Log::warning('[B2] head: no match for key=' . $key);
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