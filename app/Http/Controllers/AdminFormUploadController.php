<?php

namespace App\Http\Controllers;

use App\Services\B2DownloadStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class AdminFormUploadController extends Controller
{
    /**
     * Принимает файл через HTML-форму (обходит Mixed Content блокировку).
     * После загрузки редиректит обратно на Vercel с ключом B2 в URL.
     */
    public function uploadForm(Request $request)
    {
        if (! B2DownloadStorage::isEnabled()) {
            echo '<html><body><script>alert("B2 не настроен"); window.close();</script></body></html>';
            return;
        }

        if (!$request->hasFile('file')) {
            echo '<html><body><script>alert("Файл не выбран"); window.close();</script></body></html>';
            return;
        }

        $file = $request->file('file');
        
        // Валидация
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['exe', 'zip', 'rar', '7z'], true)) {
            echo '<html><body><script>alert("Недопустимый формат"); window.close();</script></body></html>';
            return;
        }
        
        if ($file->getSize() > 524288000) {
            echo '<html><body><script>alert("Файл слишком большой (макс 500MB)"); window.close();</script></body></html>';
            return;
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
            echo '<html><body><script>alert("Ошибка загрузки в B2"); window.close();</script></body></html>';
            return;
        }

        Log::info('[FormUpload] Uploaded: key=' . $key . ' name=' . $originalName);

        $frontendUrl = env('FRONTEND_URL', 'https://sidequest-xi-seven.vercel.app');
        $redirectUrl = rtrim($frontendUrl, '/') . '/admin?b2_key=' . urlencode($key) . '&b2_name=' . urlencode($originalName);

        // Перенаправляем обратно на Vercel с ключом
        header('Location: ' . $redirectUrl);
        exit;
    }
}