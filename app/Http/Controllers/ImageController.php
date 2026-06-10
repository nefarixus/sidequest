<?php

namespace App\Http\Controllers;

use App\Services\ImageStorage;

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
}
