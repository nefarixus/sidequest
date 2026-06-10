<?php

namespace App\Services;

use App\Models\ImageBlob;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageStorage
{
    private const IMAGE_DIR = 'uploads/images';

    /**
     * Сохранить файл на диск (Beget storage/app/public) и вернуть короткий путь.
     * В БД в img/avatar — uploads/images/xxx.jpg, не мегабайты base64.
     */
    public static function storeFromUpload(UploadedFile $file): string
    {
        return self::storeUploadedFile($file, self::IMAGE_DIR);
    }

    /**
     * Legacy data URI из колонки img → файл на диске.
     */
    public static function migrateDataUri(?string $img): ?string
    {
        if (! $img || ! str_starts_with($img, 'data:')) {
            return $img;
        }

        if (! preg_match('#^data:([^;]+);base64,(.+)$#s', $img, $matches)) {
            return $img;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false) {
            return $img;
        }

        $ext = self::extensionFromMime($matches[1] ?: 'image/jpeg');
        $path = self::IMAGE_DIR.'/'.Str::ulid().$ext;

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    /**
     * Установщики — на диск downloads/, не в image_blobs.
     */
    public static function storeBinary(UploadedFile $file, string $defaultMime = 'application/octet-stream'): string
    {
        $safeName = Str::ulid().'_'.preg_replace('/[^\w.\-]+/u', '_', $file->getClientOriginalName() ?: 'file');
        $dir = storage_path('app/downloads');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file->move($dir, $safeName);

        return 'local:'.$safeName;
    }

    public static function resolveBlob(string $reference): ?ImageBlob
    {
        if (! str_starts_with($reference, 'blob:')) {
            return null;
        }

        $id = (int) substr($reference, 5);
        if ($id <= 0) {
            return null;
        }

        return ImageBlob::find($id);
    }

    /** Публичный URL для фронта (/storage/... через Vercel proxy). */
    public static function publicUrl(?string $reference): ?string
    {
        if (! $reference) {
            return null;
        }

        if (str_starts_with($reference, 'blob:')) {
            return '/api/images/'.substr($reference, 5);
        }

        if (str_starts_with($reference, 'data:')) {
            return null;
        }

        if (str_starts_with($reference, 'uploads/')) {
            return '/api/storage/'.$reference;
        }

        if (str_starts_with($reference, 'http://') || str_starts_with($reference, 'https://')) {
            return $reference;
        }

        if (str_starts_with($reference, '/')) {
            return $reference;
        }

        return '/images/'.$reference;
    }

    /** Бинарное содержимое по ссылке blob:id, uploads/... или data:. */
    public static function readBinary(string $reference): ?array
    {
        if (str_starts_with($reference, 'blob:')) {
            $blob = self::resolveBlob($reference);
            if (! $blob) {
                return null;
            }

            if ($blob->path && Storage::disk('public')->exists($blob->path)) {
                return [
                    'binary' => Storage::disk('public')->get($blob->path),
                    'mime' => $blob->mime_type ?: 'image/jpeg',
                ];
            }

            if (! $blob->data) {
                return null;
            }

            $binary = base64_decode($blob->data, true);
            if ($binary === false) {
                return null;
            }

            return ['binary' => $binary, 'mime' => $blob->mime_type ?: 'image/jpeg'];
        }

        if (str_starts_with($reference, 'uploads/') && Storage::disk('public')->exists($reference)) {
            $mime = Storage::disk('public')->mimeType($reference) ?: 'image/jpeg';

            return [
                'binary' => Storage::disk('public')->get($reference),
                'mime' => $mime,
            ];
        }

        if (str_starts_with($reference, 'data:') && preg_match('#^data:([^;]+);base64,(.+)$#s', $reference, $m)) {
            $binary = base64_decode($m[2], true);
            if ($binary === false) {
                return null;
            }

            return ['binary' => $binary, 'mime' => $m[1]];
        }

        return null;
    }

    private static function storeUploadedFile(UploadedFile $file, string $directory): string
    {
        $ext = $file->getClientOriginalExtension()
            ? '.'.strtolower($file->getClientOriginalExtension())
            : self::extensionFromMime($file->getMimeType() ?: 'image/jpeg');
        $name = Str::ulid().$ext;

        Storage::disk('public')->putFileAs($directory, $file, $name);

        return $directory.'/'.$name;
    }

    private static function extensionFromMime(?string $mime): string
    {
        return match ($mime) {
            'image/png' => '.png',
            'image/webp' => '.webp',
            'image/gif' => '.gif',
            'image/svg+xml' => '.svg',
            default => '.jpg',
        };
    }
}
