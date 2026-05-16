<?php

namespace App\Services;

use Aws\Exception\AwsException;
use Aws\S3\S3Client;
use Illuminate\Support\Facades\Config;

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

    public static function client(): S3Client
    {
        $c = Config::get('services.b2');

        return new S3Client([
            'version'                 => 'latest',
            'region'                  => $c['region'],
            'endpoint'                => $c['endpoint'],
            'use_path_style_endpoint' => true,
            'credentials'             => [
                'key'    => $c['key_id'],
                'secret' => $c['application_key'],
            ],
        ]);
    }

    /**
     * @return array{url: string, headers: array<string, string>}
     */
    public static function presignPut(string $key, string $contentType, int $ttlSeconds = 1200): array
    {
        $bucket = Config::get('services.b2.bucket');
        $client = self::client();

        $cmd = $client->getCommand('PutObject', [
            'Bucket'      => $bucket,
            'Key'         => $key,
            'ContentType' => $contentType,
        ]);

        $req = $client->createPresignedRequest($cmd, '+' . max(60, $ttlSeconds) . ' seconds');

        return [
            'url'     => (string) $req->getUri(),
            // С presigned URL вида X-Amz-SignedHeaders=host ручной Content-Type на клиенте
            // не входит в подпись, но заставляет браузер слать preflight с
            // Access-Control-Request-Headers: content-type — при кривых CORS на B2 ломает OPTIONS.
            // Тип объекта по-прежнему задаётся в PutObject при подписи (метаданные B2).
            'headers' => [],
        ];
    }

    /**
     * Загрузить файл напрямую в B2 (сервер → B2, без CORS).
     */
    public static function upload(string $key, string $sourcePath, string $contentType = 'application/octet-stream'): bool
    {
        $bucket = Config::get('services.b2.bucket');
        try {
            self::client()->putObject([
                'Bucket'      => $bucket,
                'Key'         => $key,
                'SourceFile'  => $sourcePath,
                'ContentType' => $contentType,
            ]);
            return true;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('[B2] upload failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function presignGet(string $key, string $attachmentFilename, int $ttlSeconds = 3600): string
    {
        $bucket = Config::get('services.b2.bucket');
        $client = self::client();

        $safe = preg_replace('/["\r\n]/', '', $attachmentFilename) ?: 'download.bin';

        $cmd = $client->getCommand('GetObject', [
            'Bucket'                     => $bucket,
            'Key'                        => $key,
            'ResponseContentDisposition' => 'attachment; filename="' . $safe . '"',
        ]);

        $req = $client->createPresignedRequest($cmd, '+' . max(60, $ttlSeconds) . ' seconds');

        return (string) $req->getUri();
    }

    /**
     * @return array{ContentLength: int, ContentType: string}|null
     */
    public static function head(string $key): ?array
    {
        try {
            $r = self::client()->headObject([
                'Bucket' => Config::get('services.b2.bucket'),
                'Key'    => $key,
            ]);

            return [
                'ContentLength' => (int) $r['ContentLength'],
                'ContentType'   => (string) ($r['ContentType'] ?? ''),
            ];
        } catch (AwsException $e) {
            return null;
        }
    }

    public static function isValidKey(string $key): bool
    {
        if (! str_starts_with($key, self::KEY_PREFIX)) {
            return false;
        }
        if (strlen($key) > 384 || str_contains($key, '..')) {
            return false;
        }

        return (bool) preg_match('#^product-downloads/[a-zA-Z0-9._-]+$#', $key);
    }
}
