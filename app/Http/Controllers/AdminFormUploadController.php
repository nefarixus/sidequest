<?php

namespace App\Http\Controllers;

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
input[type=file]{display:block;margin:16px auto;color:#ccc;font-size:14px;width:100%;box-sizing:border-box}
button{background:#4ade80;color:#111;border:none;padding:14px 40px;border-radius:30px;font-size:16px;font-weight:bold;cursor:pointer;width:100%}
button:hover{background:#22c55e}
.loading{display:none;color:#fbbf24;margin-top:12px}.loading.active{display:block}
</style>
</head>
<body>
<div class="card">
<h2>Загрузка установщика</h2>
<p class="info">Допустимые форматы: .exe, .zip, .rar, .7z (до 500 MB)</p>
<form method="POST" action="" enctype="multipart/form-data">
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
     * Принимает файл, сохраняет локально и передаёт данные через postMessage.
     */
    public function uploadForm(Request $request)
    {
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
        $diskName = Str::ulid() . '_' . $safeName;
        $key = 'product-downloads/' . $diskName;

        $dir = storage_path('app/downloads');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file->move($dir, $diskName);

        Log::info('[FormUpload] Success: key=' . $key . ' name=' . $originalName);

        $json = json_encode(['key' => $key, 'name' => $originalName]);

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
</style>
</head>
<body>
<div class="card">
<div class="title">Файл загружен</div>
<p class="info">Файл: ' . htmlspecialchars($originalName) . '</p>
<p class="info">Окно закроется автоматически...</p>
<script>
try {
  window.opener.postMessage(' . $json . ', "*");
} catch(e) {}
setTimeout(function() { window.close(); }, 800);
</script>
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
<p><a href="javascript:window.close()">Закрыть окно</a></p>
</div>
</body>
</html>';
        exit;
    }
}