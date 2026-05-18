<?php

namespace App\Http\Controllers;

use App\Services\B2DownloadStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class AdminFormUploadController extends Controller
{
    /**
     * Показывает HTML-форму для ручной загрузки
     */
    public function showForm()
    {
        $frontendUrl = env('FRONTEND_URL', 'https://sidequest-xi-seven.vercel.app');
        echo '<!DOCTYPE html>
<html><head><title>Загрузка в B2</title>
<meta charset="utf-8">
<style>
body{background:#111;color:#fff;font-family:sans-serif;display:flex;justify-content:center;align-items:center;min-height:100vh;margin:0}
.card{background:#222;padding:40px;border-radius:16px;text-align:center;max-width:400px}
h2{color:#4ade80}
input[type=file]{display:block;margin:20px auto;color:#fff}
button{background:#4ade80;color:#111;border:none;padding:12px 30px;border-radius:30px;font-size:16px;font-weight:bold;cursor:pointer}
button:hover{background:#22c55e}
</style>
</head><body>
<div class="card">
<h2>📤 Загрузка установщика</h2>
<p style="color:#9ca3af">Файл будет загружен в Backblaze B2</p>
<form method="POST" action="' . url('/api/admin/form-upload') . '" enctype="multipart/form-data" target="_blank">
<input type="file" name="file" accept=".exe,.zip,.rar,.7z" required>
<button type="submit">Загрузить</button>
</form>
</div>
</body></html>';
        exit;
    }

    /**
     * Принимает файл через HTML-форму (обходит Mixed Content + CORS).
     * Загружает файл в B2 через сервер, затем редиректит на Vercel callback
     * (HTTPS страница, которая может отправлять postMessage).
     */
    public function uploadForm(Request $request)
    {
        $frontendUrl = env('FRONTEND_URL', 'https://sidequest-xi-seven.vercel.app');
        
        if (! B2DownloadStorage::isEnabled()) {
            header('Location: ' . $frontendUrl . '/api/b2-callback?error=' . urlencode('B2 не настроен'));
            exit;
        }

        if (!$request->hasFile('file')) {
            header('Location: ' . $frontendUrl . '/api/b2-callback?error=' . urlencode('Файл не выбран'));
            exit;
        }

        $file = $request->file('file');
        
        // Валидация
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['exe', 'zip', 'rar', '7z'], true)) {
            header('Location: ' . $frontendUrl . '/api/b2-callback?error=' . urlencode('Недопустимый формат'));
            exit;
        }
        
        if ($file->getSize() > 524288000) {
            header('Location: ' . $frontendUrl . '/api/b2-callback?error=' . urlencode('Файл слишком большой (макс 500MB)'));
            exit;
        }

        $originalName = $file->getClientOriginalName();
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
        $key = B2DownloadStorage::KEY_PREFIX . Str::ulid() . '_' . $safeName;
        
        $mime = match ($ext) {
            'exe' => 'application/x-msdownload',
            'zip' => 'application/zip',
            'rar' => 'application/x-rar-compressed',
            '7z'  => 'application/x-7z-compressed',
            default => 'application/octet-stream',
        };

        $uploaded = B2DownloadStorage::upload($key, $file->getPathname(), $mime);
        if (!$uploaded) {
            header('Location: ' . $frontendUrl . '/api/b2-callback?error=' . urlencode('Ошибка загрузки в B2'));
            exit;
        }

        Log::info('[FormUpload] Uploaded: key=' . $key . ' name=' . $originalName);

        // Редиректим на Vercel callback (HTTPS → может отправлять postMessage)
        $callbackUrl = rtrim($frontendUrl, '/')
            . '/api/b2-callback?b2_key=' . urlencode($key)
            . '&b2_name=' . urlencode($originalName);
        
        header('Location: ' . $callbackUrl);
        exit;
    }
}