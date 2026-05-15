<?php

namespace App\Services;

use App\Models\ImageBlob;
use Illuminate\Http\UploadedFile;

class ImageStorage
{
    /**
     * Store uploaded image and return a short reference (blob:123).
     */
    public static function storeFromUpload(UploadedFile $file): string
    {
        $blob = ImageBlob::create([
            'mime_type' => $file->getMimeType() ?: 'image/jpeg',
            'data'      => base64_encode(file_get_contents($file->getRealPath())),
        ]);

        return 'blob:' . $blob->id;
    }

    /**
     * Migrate legacy data URI stored directly in img column.
     */
    public static function migrateDataUri(?string $img): ?string
    {
        if (!$img || !str_starts_with($img, 'data:')) {
            return $img;
        }

        if (!preg_match('#^data:([^;]+);base64,(.+)$#s', $img, $matches)) {
            return $img;
        }

        $blob = ImageBlob::create([
            'mime_type' => $matches[1] ?: 'image/jpeg',
            'data'      => $matches[2],
        ]);

        return 'blob:' . $blob->id;
    }

    /**
     * Store arbitrary binary (installer, archive) and return blob:id reference.
     */
    public static function storeBinary(UploadedFile $file, string $defaultMime = 'application/octet-stream'): string
    {
        $blob = ImageBlob::create([
            'mime_type' => $file->getMimeType() ?: $defaultMime,
            'data'      => base64_encode(file_get_contents($file->getRealPath())),
        ]);

        return 'blob:' . $blob->id;
    }

    public static function resolveBlob(string $reference): ?ImageBlob
    {
        if (!str_starts_with($reference, 'blob:')) {
            return null;
        }

        $id = (int) substr($reference, 5);
        if ($id <= 0) {
            return null;
        }

        return ImageBlob::find($id);
    }
}
