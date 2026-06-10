<?php

namespace App\Http\Controllers;

use App\Services\ImageStorage;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    public function show(int $id)
    {
        $payload = ImageStorage::readBinary('blob:'.$id);

        if (! $payload) {
            abort(404);
        }

        return response($payload['binary'], 200, [
            'Content-Type' => $payload['mime'],
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    /** Файлы uploads/... с диска Beget — без symlink public/storage. */
    public function storage(string $path)
    {
        if (str_contains($path, '..')) {
            abort(404);
        }

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return response(Storage::disk('public')->get($path), 200, [
            'Content-Type' => Storage::disk('public')->mimeType($path) ?: 'application/octet-stream',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
