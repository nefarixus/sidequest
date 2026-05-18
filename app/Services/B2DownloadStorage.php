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

    /**
     * Авторизация в Backblaze B2.
     * @return array{authorizationToken: string, apiUrl: string, downloadUrl: string}|null
     */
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
     * Получить URL для загрузки в B2.
     * @return array{uploadUrl: string, authorizationToken: string}|null
     */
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

    /**
     * Загрузить файл напрямую в Backblaze B2 через HTTP API (без S3 SDK).
     * Использует b2_upload_file — прямой HTTP upload.
     */
    public static function upload(string $key, string $sourcePath, string $contentType = 'application/octet-stream'): bool
    {
        if (!file_exists($sourcePath)) {
            Log::error('[B2] File not found: ' . $sourcePath);
            return false;
        }

        // Шаг 1: Авторизация
        $auth = self::authorize();
        if (!$auth) {
            return false;
        }

        // Шаг 2: Получение upload URL
        $uploadInfo = self::getUploadUrl($auth['apiUrl'], $auth['authorizationToken']);
        if (!$uploadInfo) {
            return false;
        }

        // Шаг 3: Загрузка файла напрямую через HTTP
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
            ])->timeout(300) // 5 минут на загрузку 500MB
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
     * Получить presigned URL для PUT из браузера.
     */
    public static function presignPut(string $key, ?string $contentType = null, int $ttlSeconds = 1200): array
    {
        $bucket = Config::get('services.b2.bucket');

        $params = [
            'Bucket' => $bucket,
            'Key' => $key,
        ];
        if ($contentType) {
            $params['ContentType'] = $contentType;
        }

        $client = self::s3Client();
        $cmd = $client->getCommand('PutObject', $params);
        $req = $client->createPresignedRequest($cmd, '+' . max(60, $ttlSeconds) . ' seconds');

        return [
            'url' => (string) $req->getUri(),
            'headers' => [],
        ];
    }

    /**
     * Получить presigned URL для GET (скачивание).
     */
    public static function presignGet(string $key, string $attachmentFilename, int $ttlSeconds = 3600): string
    {
        $bucket = Config::get('services.b2.bucket');
        $client = self::s3Client();

        $safe = preg_replace('/["\r\n]/', '', $attachmentFilename) ?: 'download.bin';

        $cmd = $client->getCommand('GetObject', [
            'Bucket' => $bucket,
            'Key' => $key,
            'ResponseContentDisposition' => 'attachment; filename="' . $safe . '"',
        ]);

        $req = $client->createPresignedRequest($cmd, '+' . max(60, $ttlSeconds) . ' seconds');

        return (string) $req->getUri();
    }

    /**
     * Проверка существования файла в B2.
     */
    public static function head(string $key): ?array
    {
        $auth = self::authorize();
        if (!$auth) return null;

        $bucket = Config::get('services.b2.bucket');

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
            foreach ($files as $file) {
                if ($file['fileName'] === $key) {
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
        if (!str_starts_with($key, self::KEY_PREFIX)) {
            return false;
        }
        if (strlen($key) > 384 || str_contains($key, '..')) {
            return false;
        }

        return (bool) preg_match('#^product-downloads/[a-zA-Z0-9._-]+$#', $key);
    }

    private static function s3Client(): \Aws\S3\S3Client
    {
        $c = Config::get('services.b2');

        return new \Aws\S3\S3Client([
            'version' => 'latest',
            'region' => $c['region'],
            'endpoint' => $c['endpoint'],
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => $c['key_id'],
                'secret' => $c['application_key'],
            ],
        ]);
    }
}