<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class AdminFormUploadController extends Controller
{
    public function showForm()
    {
        $html = <<< 'HTMLEOF'
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Загрузка установщика</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    background: linear-gradient(135deg, #0f0f0f 0%, #1a1a2e 50%, #16213e 100%);
    color: #f9fafb;
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}
.card {
    background: rgba(31, 41, 55, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 20px;
    padding: 40px 32px;
    text-align: center;
    max-width: 480px;
    width: 100%;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
}
.icon-wrapper {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, #4ade80 0%, #22c55e 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    box-shadow: 0 0 30px rgba(74, 222, 128, 0.3);
}
.icon-wrapper svg { width: 32px; height: 32px; color: #0f172a; }
h2 { color: #f9fafb; font-size: 22px; font-weight: 600; margin: 0 0 12px; }
.info { color: #9ca3af; font-size: 13px; margin: 8px 0 24px; }
.info-highlight {
    background: rgba(79, 70, 229, 0.15);
    border: 1px dashed rgba(79, 70, 229, 0.4);
    border-radius: 10px;
    padding: 12px 16px;
    margin: 16px 0;
    color: #818cf8;
    font-size: 12px;
    text-align: left;
}
.upload-form { margin-top: 20px; }
.file-input-wrapper {
    margin-bottom: 20px;
    text-align: left;
}
.file-input-wrapper label {
    display: block;
    color: #9ca3af;
    font-size: 13px;
    margin-bottom: 8px;
}
.file-input-wrapper input[type="file"] {
    width: 100%;
    padding: 12px;
    background: rgba(0, 0, 0, 0.28);
    border: 1px solid rgba(255, 255, 255, 0.14);
    border-radius: 10px;
    color: #e5e7eb;
    font-size: 14px;
    cursor: pointer;
}
.file-input-wrapper input[type="file"]::-webkit-file-upload-button {
    background: linear-gradient(135deg, #4ade80 0%, #22c55e 100%);
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    color: #0f172a;
    font-weight: 600;
    cursor: pointer;
    margin-right: 12px;
}
.upload-btn {
    width: 100%;
    padding: 14px 24px;
    background: linear-gradient(135deg, #4ade80 0%, #22c55e 100%);
    color: #0f172a;
    border: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}
.upload-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(74, 222, 128, 0.4);
}
.upload-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}
.progress-container {
    display: none;
    margin-top: 20px;
}
.progress-container.active {
    display: block;
}
.progress-label {
    color: #9ca3af;
    font-size: 13px;
    margin-bottom: 8px;
    text-align: left;
}
.progress-bar {
    width: 100%;
    height: 8px;
    background: rgba(0, 0, 0, 0.28);
    border-radius: 4px;
    overflow: hidden;
}
.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #4ade80 0%, #22c55e 100%);
    border-radius: 4px;
    transition: width 0.3s ease;
    width: 0%;
}
.progress-percent {
    color: #4ade80;
    font-size: 12px;
    text-align: right;
    margin-top: 6px;
}
</style>
</head>
<body>
<div class="card">
    <div class="icon-wrapper">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
        </svg>
    </div>
    <h2>Загрузка установщика</h2>
    <p class="info">Выберите файл для загрузки на сервер</p>
    <div class="info-highlight">
        <strong>Форматы:</strong> .exe, .zip, .rar, .7z<br>
        <strong>Макс. размер:</strong> 500 МБ
    </div>
    <form id="uploadForm" method="POST" action="" enctype="multipart/form-data" class="upload-form">
        <div class="file-input-wrapper">
            <label for="file">Выберите файл:</label>
            <input type="file" name="file" id="file" accept=".exe,.zip,.rar,.7z" required>
        </div>
        <button type="submit" class="upload-btn" id="uploadBtn">Загрузить файл</button>
    </form>
    <div class="progress-container" id="progressContainer">
        <div class="progress-label">Загрузка...</div>
        <div class="progress-bar">
            <div class="progress-fill" id="progressFill"></div>
        </div>
        <div class="progress-percent" id="progressPercent">0%</div>
    </div>
</div>
<script>
(function() {
    const form = document.getElementById('uploadForm');
    const uploadBtn = document.getElementById('uploadBtn');
    const progressContainer = document.getElementById('progressContainer');
    const progressFill = document.getElementById('progressFill');
    const progressPercent = document.getElementById('progressPercent');

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const fileInput = document.getElementById('file');
        if (!fileInput.files || fileInput.files.length === 0) {
            return;
        }

        const formData = new FormData(form);
        uploadBtn.disabled = true;
        progressContainer.classList.add('active');

        const xhr = new XMLHttpRequest();

        // Отслеживаем прогресс загрузки
        xhr.upload.addEventListener('progress', function(e) {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                progressFill.style.width = percent + '%';
                progressPercent.textContent = percent + '%';
                if (window.opener) {
                    window.opener.postMessage({ progress: percent }, '*');
                }
                console.log('[Upload] Upload Progress:', percent + '%');
            }
        });

        // Также отслеживаем общий прогресс (для fallback)
        xhr.addEventListener('progress', function(e) {
            if (e.lengthComputable && e.total > 0) {
                const percent = Math.round((e.loaded / e.total) * 100);
                progressFill.style.width = percent + '%';
                progressPercent.textContent = percent + '%';
                if (window.opener) {
                    window.opener.postMessage({ progress: percent }, '*');
                }
                console.log('[Upload] XHR Progress:', percent + '%');
            }
        });

        // Имитация прогресса для маленьких файлов (если реальный прогресс не приходит)
        let progressInterval = null;
        let simulatedProgress = 0;

        xhr.addEventListener('load', function() {
            console.log('[Upload] Load - Status:', xhr.status);
            console.log('[Upload] Response:', xhr.responseText.substring(0, 200));
            
            // Останавливаем симуляцию прогресса
            if (progressInterval) {
                clearInterval(progressInterval);
                progressInterval = null;
            }
            
            if (xhr.status === 200) {
                // Отправляем финальный прогресс
                if (window.opener) {
                    window.opener.postMessage({ progress: 100 }, '*');
                }
                try {
                    const response = JSON.parse(xhr.responseText);
                    console.log('[Upload] Parsed response:', response);
                    if (response.success && response.key) {
                        // Отправляем данные об успехе
                        if (window.opener) {
                            window.opener.postMessage({
                                key: response.key,
                                name: response.name
                            }, '*');
                        }
                        setTimeout(function() {
                            window.close();
                        }, 1500);
                    } else {
                        progressPercent.textContent = 'Ошибка сервера!';
                        progressFill.style.background = '#ef4444';
                        uploadBtn.disabled = false;
                    }
                } catch (e) {
                    progressPercent.textContent = 'Ошибка парсинга ответа!';
                    progressFill.style.background = '#ef4444';
                    uploadBtn.disabled = false;
                    console.error('[Upload] Parse error:', e, 'Response:', xhr.responseText);
                }
            } else {
                progressPercent.textContent = 'Ошибка ' + xhr.status + '!';
                progressFill.style.background = '#ef4444';
                uploadBtn.disabled = false;
            }
        });

        xhr.addEventListener('error', function() {
            progressPercent.textContent = 'Ошибка сети!';
            progressFill.style.background = '#ef4444';
            uploadBtn.disabled = false;
            console.error('[Upload] Network error');
            
            // Останавливаем симуляцию
            if (progressInterval) {
                clearInterval(progressInterval);
                progressInterval = null;
            }
        });

        xhr.open('POST', '');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.send(formData);
        
        // Запускаем имитацию прогресса для маленьких файлов (начинаем с 5%)
        simulatedProgress = 5;
        progressInterval = setInterval(function() {
            if (simulatedProgress < 90) {
                simulatedProgress += Math.floor(Math.random() * 10) + 1;
                if (simulatedProgress > 90) simulatedProgress = 90;
                progressFill.style.width = simulatedProgress + '%';
                progressPercent.textContent = simulatedProgress + '%';
                if (window.opener) {
                    window.opener.postMessage({ progress: simulatedProgress }, '*');
                }
                console.log('[Upload] Simulated Progress:', simulatedProgress + '%');
            }
        }, 200);
    });
})();
</script>
HTMLEOF;
        echo $html;
        exit;
    }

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

        // Если AJAX запрос - возвращаем JSON
        $isAjax = $request->hasHeader('X-Requested-With') || $request->wantsJson();
        
        if ($isAjax) {
            return response()->json([
                'success' => true,
                'key' => $key,
                'name' => $originalName
            ]);
        }

        $json = json_encode(['key' => $key, 'name' => $originalName]);

        $successHtml = <<< SUCCESSHTML
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Загружено</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    background: linear-gradient(135deg, #0f0f0f 0%, #1a1a2e 50%, #16213e 100%);
    color: #f9fafb;
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}
.card {
    background: rgba(31, 41, 55, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 20px;
    padding: 40px 32px;
    text-align: center;
    max-width: 500px;
    width: 100%;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
    animation: slideIn 0.4s ease;
}
@keyframes slideIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.check-icon {
    width: 80px; height: 80px;
    background: linear-gradient(135deg, #4ade80 0%, #22c55e 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    box-shadow: 0 0 40px rgba(74, 222, 128, 0.4);
    animation: scaleIn 0.5s ease 0.2s both;
}
@keyframes scaleIn { from { opacity: 0; transform: scale(0); } to { opacity: 1; transform: scale(1); } }
.check-icon svg { width: 40px; height: 40px; color: #0f172a; }
.title { color: #f9fafb; font-size: 24px; font-weight: 600; margin: 0 0 12px; }
.file-info {
    background: rgba(74, 222, 128, 0.1);
    border: 1px solid rgba(74, 222, 128, 0.25);
    border-radius: 12px;
    padding: 16px 20px;
    margin: 16px 0;
}
.file-name { color: #4ade80; font-size: 14px; font-weight: 500; word-break: break-all; margin-bottom: 8px; }
.close-info { color: #9ca3af; font-size: 13px; margin: 8px 0; }
</style>
</head>
<body>
<div class="card">
    <div class="check-icon">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
        </svg>
    </div>
    <div class="title">Файл успешно загружен!</div>
    <div class="file-info">
        <div class="file-name">SUCCESSNAME</div>
    </div>
    <p class="close-info">Окно закроется автоматически...</p>
    <script>
try { window.opener.postMessage(SUCCESSJSON, "*"); } catch(e) {}
setTimeout(function() { window.close(); }, 1200);
</script>
</div>
</body>
</html>
SUCCESSHTML;
        $successHtml = str_replace('SUCCESSNAME', htmlspecialchars($originalName), $successHtml);
        $successHtml = str_replace('SUCCESSJSON', $json, $successHtml);
        echo $successHtml;
        exit;
    }

    private function showError(string $message)
    {
        $errorHtml = <<< 'ERRORHTML'
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ошибка</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    background: linear-gradient(135deg, #0f0f0f 0%, #1a1a2e 50%, #16213e 100%);
    color: #f9fafb;
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}
.card {
    background: rgba(31, 41, 55, 0.95);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 20px;
    padding: 40px 32px;
    text-align: center;
    max-width: 450px;
    width: 100%;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
    animation: slideIn 0.4s ease;
}
@keyframes slideIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.error-icon {
    width: 70px; height: 70px;
    background: linear-gradient(135deg, #f87171 0%, #ef4444 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    box-shadow: 0 0 40px rgba(248, 113, 113, 0.4);
    animation: shake 0.5s ease;
}
@keyframes shake { 0%, 100% { transform: translateX(0) scale(1); } 25% { transform: translateX(-8px) scale(1.1); } 75% { transform: translateX(8px) scale(1.1); } }
.error-icon svg { width: 36px; height: 36px; color: #fff; }
.title { color: #f87171; font-size: 22px; font-weight: 600; margin: 0 0 12px; }
.message {
    color: #fca5a5;
    font-size: 14px;
    line-height: 1.6;
    margin: 16px 0 24px;
    padding: 16px;
    background: rgba(248, 113, 113, 0.1);
    border: 1px solid rgba(248, 113, 113, 0.25);
    border-radius: 10px;
}
.close-btn {
    display: inline-block;
    padding: 12px 32px;
    background: rgba(147, 197, 253, 0.15);
    border: 1px solid rgba(147, 197, 253, 0.3);
    border-radius: 10px;
    color: #93c5fd;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s;
    cursor: pointer;
}
.close-btn:hover {
    background: rgba(147, 197, 253, 0.25);
    border-color: rgba(147, 197, 253, 0.5);
    transform: translateY(-2px);
}
</style>
</head>
<body>
<div class="card">
    <div class="error-icon">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </div>
    <div class="title">Ошибка загрузки</div>
    <div class="message">ERRORMSG</div>
    <a href="javascript:window.close()" class="close-btn">Закрыть окно</a>
</div>
</body>
</html>
ERRORHTML;
        echo str_replace('ERRORMSG', htmlspecialchars($message), $errorHtml);
        exit;
    }
}
