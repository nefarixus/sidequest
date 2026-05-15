<?php

namespace App\Http\Controllers;

use App\Models\ImageBlob;

class ImageController extends Controller
{
    public function show(int $id)
    {
        $blob = ImageBlob::findOrFail($id);
        $binary = base64_decode($blob->data, true);

        if ($binary === false) {
            abort(404);
        }

        return response($binary, 200, [
            'Content-Type'  => $blob->mime_type,
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
