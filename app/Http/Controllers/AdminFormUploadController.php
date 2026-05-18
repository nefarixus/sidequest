<?php

namespace App\Http\Controllers;

use App\Services\B2DownloadStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class AdminFormUploadController extends Controller
{
    /**
     * Показывает HTML-форму для загрузки файла.
     */
    public function showForm()
    {
        $frontendUrl = env('FRONTEND_URL', 'https://sidequest-xi-seven.vercel.app');
        echo '<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Загрузка установщика</title>
<style>
body{background:#111;color:#fff;font-family:sans-serif;margin:0;min-height:100vh;display:flex;justify-content:center;align-items:center}
.card{background:#1a1a2e;padding:30px;border-radius:16px;text-align:center;max-width:450px;width:90%}
h2{color:#4ade80;margin-top:0}
.info{color:#9ca3af;font-size:13px;margin:12px 0}
.hint{background:rgba(251,191,36,.1);border:1px solid rgba(251,191,36,.25);border-radius:10px;padding:12px;margin:16px 0;font-size:13px;color:#fbbf24;text-align:left;line-height:1.5}
input[type=file]{display:block;margin:16px auto;color:#ccc;font-size:14px;width:100%;box-sizing:border-box}
button{background:#4ade80;color:#111;border:none;padding:14px 40px;border-radius:30px;font-size:16px;font-weight:bold;cursor:pointer;width:100%}
button:hover{background:#22c55e}
.loading{display:none;color:#fbbf24;margin-top:12px}.loading.active{display:block}
</style>
</head>
<body>
<div class="card">
<h2>Загрузка установщика</h2>
<div class="hint">
<strong>Важно:</strong> Выберите тот же файл, который вы указали в форме администратора на сайте. Если вы не указывали файл на сайте — сначала вернитесь, выберите его, а затем откройте эту страницу заново.
</div>
<p class="info">Допустимые форматы: .exe, .zip, .rar, .7z (до 500 MB)</p>
<form method="POST" action="http://rxeltyi.beget.tech/api/admin/form-upload" enctype="multipart/form-data">
<input type="file" name="file" accept=".exe,.zip,.rar,.7z" required>
<button type="submit" onclick="this.disabled=true;document.querySelector(\'.loading\').classList.add(\'active\');this.form.submit()">Загрузить</button>
<div class="loading">Файл загружается. Не закрывайте страницу.</div>
</form>
</div>
</body>
</html>';
        exit;
    }

    /**
     * Принимает файл, загружает в B2.
     */
    public function uploadForm(Request $request)
    {
        $frontendUrl = env('FRONTEND_URL', 'https://sidequest-xi-seven.vercel.app');

        if (!B2DownloadStorage::isEnabled()) {
            $this->showError('B2 не настроен на сервере');
            return;
        }

        if (!$request->hasFile('file')) {
            $this->showError('Файл не выбран');
            return;
        }

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());

        if (!in_array($ext, ['exe', 'zip', 'rar', '7z'], true)) {
            $this->showError('Недопустимый формат. Разрешены: exe, zip, rar, 7z');
            return;
        }

        if ($file->getSize() > 524288000) {
            $this->showError('Файл слишком большой (макс 500 MB)');
            return;
        }

        $originalName = $file->getClientOriginalName();
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
        $key = B2DownloadStorage::KEY_PREFIX . Str::ulid() . '_' . $safeName;

        $mime = match ($ext) {
            'exe' => 'application/x-msdownload',
            'zip' => 'application/zip',
            'rar' => 'application/x-rar-compressed',
            '7z' => 'application/x-7z-compressed',
            default => 'application/octet-stream',
        };

        $uploaded = B2DownloadStorage::upload($key, $file->getPathname(), $mime);

        if (!$uploaded) {
            $this->showError('Ошибка при загрузке в Backblaze B2');
            return;
        }

        Log::info('[FormUpload] Success: key=' . $key . ' name=' . $originalName);

        $backUrl = rtrim($frontendUrl, '/') . '/admin?b2_key=' . urlencode($key) . '&b2_name=' . urlencode($originalName);

        echo '<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Загружено</title>
<style>
body{background:#111;color:#fff;font-family:sans-serif;margin:0;min-height:100vh;display:flex;justify-content:center;align-items:center}
.card{background:#1a1a2e;padding:30px;border-radius:16px;text-align:center;max-width:500px;width:90%}
.title{color:#4ade80;font-size:20px;font-weight:bold;margin:8px 0}
.info{color:#9ca3af;font-size:13px;margin:8px 0}
.key-box{background:#222;padding:12px;border-radius:8px;word-break:break-all;font-size:12px;color:#9ca3af;margin:16px 0;text-align:left}
a{display:inline-block;background:#4ade80;color:#111;padding:14px 40px;border-radius:30px;text-decoration:none;font-weight:bold;font-size:16px;margin-top:16px}
a:hover{background:#22c55e}
</style>
</head>
<body>
<div class="card">
<div class="title">Файл загружен в Backblaze B2</div>
<p class="info">Файл: ' . htmlspecialchars($originalName) . '</p>
<a href="' . $backUrl . '">Вернуться в админку</a>
<p class="info" style="margin-top:16px">После возврата нажмите "Добавить в каталог" для создания товара.</p>
</div>
</body>
</html>';
        exit;
    }

    private function showError(string $message)
    {
        echo '<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Ошибка</title>
<style>
body{background:#111;color:#fff;font-family:sans-serif;display:flex;justify-content:center;align-items:center;min-height:100vh;margin:0}
.card{background:#1a1a2e;padding:30px;border-radius:16px;text-align:center;max-width:400px}
.message{color:#f87171;margin:12px 0}a{color:#60a5fa}
</style>
</head>
<body>
<div class="card">
<div class="message">' . htmlspecialchars($message) . '</div>
<p><a href="javascript:window.close()">Закрыть вкладку</a></p>
</div>
</body>
</html>';
        exit;
    }
}