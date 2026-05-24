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
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Загрузка установщика</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: linear-gradient(135deg, #0f0f0f 0%, #1a1a2e 50%, #16213e 100%);
    color: #f9fafb;
    font-family: \'Inter\', -apple-system, BlinkMacSystemFont, sans-serif;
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

.icon-wrapper svg {
    width: 32px;
    height: 32px;
    color: #0f172a;
}

h2 {
    color: #f9fafb;
    font-size: 22px;
    font-weight: 600;
    margin: 0 0 12px;
    letter-spacing: -0.02em;
}

.info {
    color: #9ca3af;
    font-size: 13px;
    margin: 8px 0 24px;
    line-height: 1.5;
}

.info-highlight {
    background: rgba(79, 70, 229, 0.15);
    border: 1px dashed rgba(79, 70, 229, 0.4);
    border-radius: 10px;
    padding: 12px 16px;
    margin: 16px 0;
    color: #818cf8;
    font-size: 12px;
}

.file-drop-area {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    border: 2px dashed rgba(148, 163, 184, 0.4);
    border-radius: 14px;
    background: rgba(15, 23, 42, 0.5);
    cursor: pointer;
    transition: all 0.3s ease;
    margin-bottom: 20px;
}

.file-drop-area:hover,
.file-drop-area.drag-over {
    border-color: #4ade80;
    background: rgba(74, 222, 128, 0.05);
}

.file-drop-area.has-file {
    border-style: solid;
    border-color: #4ade80;
    background: rgba(74, 222, 128, 0.1);
}

.file-input {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

.drop-icon {
    width: 48px;
    height: 48px;
    color: #64748b;
    margin-bottom: 12px;
    transition: color 0.3s;
}

.file-drop-area:hover .drop-icon,
.file-drop-area.drag-over .drop-icon {
    color: #4ade80;
}

.drop-text {
    color: #cbd5e1;
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 4px;
}

.drop-subtext {
    color: #64748b;
    font-size: 12px;
}

.file-name {
    display: none;
    background: rgba(74, 222, 128, 0.15);
    border: 1px solid rgba(74, 222, 128, 0.3);
    border-radius: 8px;
    padding: 10px 14px;
    color: #4ade80;
    font-size: 13px;
    margin-bottom: 16px;
    word-break: break-all;
}

.file-name.show {
    display: block;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-5px); }
    to { opacity: 1; transform: translateY(0); }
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
    position: relative;
    overflow: hidden;
}

.upload-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.upload-btn:hover::before {
    left: 100%;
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

.loading {
    display: none;
    color: #fbbf24;
    font-size: 13px;
    margin-top: 16px;
    padding: 12px;
    background: rgba(251, 191, 36, 0.1);
    border-radius: 8px;
    border: 1px solid rgba(251, 191, 36, 0.2);
}

.loading.active {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.spinner {
    width: 18px;
    height: 18px;
    border: 2px solid rgba(251, 191, 36, 0.3);
    border-top-color: #fbbf24;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.error-msg {
    display: none;
    color: #f87171;
    font-size: 13px;
    margin-top: 16px;
    padding: 12px;
    background: rgba(248, 113, 113, 0.1);
    border-radius: 8px;
    border: 1px solid rgba(248, 113, 113, 0.2);
}

.error-msg.show {
    display: block;
    animation: shake 0.4s ease;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-8px); }
    75% { transform: translateX(8px); }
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
    
    <div class="file-drop-area" id="dropArea">
        <input type="file" name="file" id="fileInput" class="file-input" accept=".exe,.zip,.rar,.7z" required>
        <svg class="drop-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <div class="drop-text">Перетащите файл сюда</div>
        <div class="drop-subtext">или нажмите для выбора</div>
    </div>
    
    <div class="file-name" id="fileName"></div>
    
    <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
        <button type="submit" class="upload-btn" id="uploadBtn">Загрузить файл</button>
    </form>
    
    <div class="loading" id="loading">
        <div class="spinner"></div>
        <span>Файл загружается... Пожалуйста, подождите</span>
    </div>
    
    <div class="error-msg" id="errorMsg"></div>
</div>

<script>
const dropArea = document.getElementById('dropArea');
const fileInput = document.getElementById('fileInput');
const fileName = document.getElementById('fileName');
const uploadBtn = document.getElementById('uploadBtn');
const loading = document.getElementById('loading');
const errorMsg = document.getElementById('errorMsg');
const uploadForm = document.getElementById('uploadForm');

// Drag & drop effects
['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    dropArea.addEventListener(eventName, preventDefaults, false);
});

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

['dragenter', 'dragover'].forEach(eventName => {
    dropArea.addEventListener(eventName, highlight, false);
});

['dragleave', 'drop'].forEach(eventName => {
    dropArea.addEventListener(eventName, unhighlight, false);
});

function highlight(e) {
    dropArea.classList.add('drag-over');
}

function unhighlight(e) {
    dropArea.classList.remove('drag-over');
}

// Handle file drop
dropArea.addEventListener('drop', handleDrop, false);

function handleDrop(e) {
    const dt = e.dataTransfer;
    const files = dt.files;
    
    // Передаём файлы в input через DataTransfer API
    if (files.length > 0) {
        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(files[0]);
        fileInput.files = dataTransfer.files;
        handleFiles(files);
    }
}

// Handle file selection
fileInput.addEventListener('change', function() {
    handleFiles(this.files);
});

function handleFiles(files) {
    if (files.length > 0) {
        const file = files[0];
        fileName.textContent = 'Выбран: ' + file.name;
        fileName.classList.add('show');
        dropArea.classList.add('has-file');
        uploadBtn.disabled = false;
        errorMsg.classList.remove('show');
    }
}

// Handle form submit
uploadForm.addEventListener('submit', function(e) {
    if (fileInput.files.length === 0) {
        e.preventDefault();
        errorMsg.textContent = 'Пожалуйста, выберите файл';
        errorMsg.classList.add('show');
        return false;
    }
    
    // Показываем индикатор загрузки ПЕРЕД отправкой
    loading.classList.add('active');
    uploadBtn.disabled = true;
    dropArea.style.pointerEvents = 'none';
    
    // Отключаем обработку ошибок при submit
    errorMsg.classList.remove('show');
});

// Close on escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        window.close();
    }
});
</script>
</body>
</html>';
        exit;
    }

.upload-btn::before {
    content: \'\';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.upload-btn:hover::before {
    left: 100%;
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

.loading {
    display: none;
    color: #fbbf24;
    font-size: 13px;
    margin-top: 16px;
    padding: 12px;
    background: rgba(251, 191, 36, 0.1);
    border-radius: 8px;
    border: 1px solid rgba(251, 191, 36, 0.2);
}

.loading.active {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.spinner {
    width: 18px;
    height: 18px;
    border: 2px solid rgba(251, 191, 36, 0.3);
    border-top-color: #fbbf24;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.error-msg {
    display: none;
    color: #f87171;
    font-size: 13px;
    margin-top: 16px;
    padding: 12px;
    background: rgba(248, 113, 113, 0.1);
    border-radius: 8px;
    border: 1px solid rgba(248, 113, 113, 0.2);
}

.error-msg.show {
    display: block;
    animation: shake 0.4s ease;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-8px); }
    75% { transform: translateX(8px); }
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
    
    <div class="file-drop-area" id="dropArea">
        <input type="file" name="file" id="fileInput" class="file-input" accept=".exe,.zip,.rar,.7z" required>
        <svg class="drop-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <div class="drop-text">Перетащите файл сюда</div>
        <div class="drop-subtext">или нажмите для выбора</div>
    </div>
    
    <div class="file-name" id="fileName"></div>
    
    <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
        <button type="submit" class="upload-btn" id="uploadBtn">Загрузить файл</button>
    </form>
    
    <div class="loading" id="loading">
        <div class="spinner"></div>
        <span>Файл загружается... Пожалуйста, подождите</span>
    </div>
    
    <div class="error-msg" id="errorMsg"></div>
</div>

<script>
const dropArea = document.getElementById(\'dropArea\');
const fileInput = document.getElementById(\'fileInput\');
const fileName = document.getElementById(\'fileName\');
const uploadBtn = document.getElementById(\'uploadBtn\');
const loading = document.getElementById(\'loading\');
const errorMsg = document.getElementById(\'errorMsg\');

// Drag & drop effects
[\'dragenter\', \'dragover\', \'dragleave\', \'drop\'].forEach(eventName => {
    dropArea.addEventListener(eventName, preventDefaults, false);
});

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

[\'dragenter\', \'dragover\'].forEach(eventName => {
    dropArea.addEventListener(eventName, highlight, false);
});

[\'dragleave\', \'drop\'].forEach(eventName => {
    dropArea.addEventListener(eventName, unhighlight, false);
});

function highlight(e) {
    dropArea.classList.add(\'drag-over\');
}

function unhighlight(e) {
    dropArea.classList.remove(\'drag-over\');
}

// Handle file drop
dropArea.addEventListener('drop', handleDrop, false);

function handleDrop(e) {
    const dt = e.dataTransfer;
    const files = dt.files;
    
    // Передаём файлы в input через DataTransfer API
    if (files.length > 0) {
        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(files[0]);
        fileInput.files = dataTransfer.files;
        handleFiles(files);
    }
}

// Handle file selection
fileInput.addEventListener('change', function() {
    handleFiles(this.files);
});

function handleFiles(files) {
    if (files.length > 0) {
        const file = files[0];
        fileName.textContent = \'Выбран: \' + file.name;
        fileName.classList.add(\'show\');
        dropArea.classList.add(\'has-file\');
        uploadBtn.disabled = false;
        errorMsg.classList.remove(\'show\');
    }
}

// Show error
function showError(message) {
    errorMsg.textContent = message;
    errorMsg.classList.add(\'show\');
}

// Show loading
uploadBtn.addEventListener(\'click\', function() {
    if (fileInput.files.length === 0) {
        showError(\'Пожалуйста, выберите файл\');
        return false;
    }
    loading.classList.add(\'active\');
    uploadBtn.disabled = true;
});

// Close on escape
document.addEventListener(\'keydown\', function(e) {
    if (e.key === \'Escape\') {
        window.close();
    }
});
</script>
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
    font-family: \'Inter\', sans-serif;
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
@keyframes slideIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
.check-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #4ade80 0%, #22c55e 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    box-shadow: 0 0 40px rgba(74, 222, 128, 0.4);
    animation: scaleIn 0.5s ease 0.2s both;
}
@keyframes scaleIn {
    from { opacity: 0; transform: scale(0); }
    to { opacity: 1; transform: scale(1); }
}
.check-icon svg {
    width: 40px;
    height: 40px;
    color: #0f172a;
}
.title {
    color: #f9fafb;
    font-size: 24px;
    font-weight: 600;
    margin: 0 0 12px;
}
.file-info {
    background: rgba(74, 222, 128, 0.1);
    border: 1px solid rgba(74, 222, 128, 0.25);
    border-radius: 12px;
    padding: 16px 20px;
    margin: 16px 0;
}
.file-name {
    color: #4ade80;
    font-size: 14px;
    font-weight: 500;
    word-break: break-all;
    margin-bottom: 8px;
}
.close-info {
    color: #9ca3af;
    font-size: 13px;
    margin: 8px 0;
}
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
        <div class="file-name">' . htmlspecialchars($originalName) . '</div>
    </div>
    <p class="close-info">Окно закроется автоматически...</p>
    <script>
try {
  window.opener.postMessage(' . $json . ', "*");
} catch(e) {}
setTimeout(function() { window.close(); }, 1200);
</script>
</div>
</body>
</html>';
        exit;
    }

    private function showError(string $message)
    {
        echo '<!DOCTYPE html>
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
    font-family: \'Inter\', sans-serif;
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
@keyframes slideIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
.error-icon {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, #f87171 0%, #ef4444 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    box-shadow: 0 0 40px rgba(248, 113, 113, 0.4);
    animation: shake 0.5s ease;
}
@keyframes shake {
    0%, 100% { transform: translateX(0) scale(1); }
    25% { transform: translateX(-8px) scale(1.1); }
    75% { transform: translateX(8px) scale(1.1); }
}
.error-icon svg {
    width: 36px;
    height: 36px;
    color: #fff;
}
.title {
    color: #f87171;
    font-size: 22px;
    font-weight: 600;
    margin: 0 0 12px;
}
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
    <div class="message">' . htmlspecialchars($message) . '</div>
    <a href="javascript:window.close()" class="close-btn">Закрыть окно</a>
</div>
</body>
</html>';
        exit;
    }
}