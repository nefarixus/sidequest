<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Services\PostgresSequenceService;
use App\Support\PgBool;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;

class AdminAccessoryController extends Controller
{
    private function requireAdmin(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'admin') {
            abort(403, 'Доступ запрещён. Требуются права администратора.');
        }
        return $user;
    }
    
    public function index(Request $request): JsonResponse
    {
        $this->requireAdmin($request);
        $accessories = Accessory::orderBy('sort_order')->orderBy('id')->get();
        return response()->json([
            'accessories' => $accessories,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->requireAdmin($request);
        Log::info('[AdminAccessory] STORE request', [
            'method' => $request->method(),
            'has_file' => $request->hasFile('media') ? 'YES' : 'NO',
            'all_files' => array_keys($request->allFiles()),
            'content_type' => $request->header('Content-Type'),
            'all_input' => $request->except(['media']),
        ]);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:frame,title,icon',
            'description' => 'nullable|string',
            'price' => 'required|integer|min:0',
            'is_rare' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_rare'] = PgBool::raw($request->boolean('is_rare', false));
        $validated['is_featured'] = PgBool::raw($request->boolean('is_featured', false));
        $validated['is_active'] = PgBool::raw($request->boolean('is_active', true));
        $validated['sort_order'] = $request->integer('sort_order', 0);
        $validated['image_url'] = null;

        if ($request->hasFile('media')) {
            $result = $this->saveMediaFile($request->file('media'), $validated['name']);
            if ($result['error']) {
                return response()->json(['ok' => false, 'message' => $result['error']], 422);
            }
            $validated['image_url'] = $result['url'];
        }

        try {
            $accessory = PostgresSequenceService::runWithSequenceRetry(
                fn () => Accessory::create($validated)
            );
        } catch (\Exception $e) {
            Log::error('[AdminAccessory] create failed: ' . $e->getMessage());
            return response()->json([
                'ok' => false,
                'message' => 'Ошибка при создании аксессуара: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Аксессуар создан',
            'accessory' => $accessory,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $this->requireAdmin($request);
        Log::info('[AdminAccessory] UPDATE raw input data', [
            'method' => $request->method(),
            'all_input' => $request->all(),
            'input_keys' => array_keys($request->all()),
            'request_data' => $request->except(['media']),
            'has_files' => $request->hasFile('media'),
            'all_files' => array_keys($request->allFiles()),
            'content_type' => $request->header('Content-Type'),
            'raw_request_body' => $request->getContent(),
            '_POST' => $_POST,
            '_FILES' => array_keys($_FILES),
        ]);

        // Для PUT-запросов с multipart/form-data Laravel может не распознавать поля
        // Пробуем получить данные различными способами
        $inputData = $request->all();
        
        // Проверяем, есть ли данные в $_POST (иногда Laravel заполняет их для multipart)
        if (empty($inputData) && !empty($_POST)) {
            $inputData = $_POST;
        }
        
        // Если все еще пусто и Content-Type multipart, пробуем вручную распарсить тело запроса
        if (empty($inputData) && strpos($request->header('Content-Type'), 'multipart/form-data') !== false) {
            $rawBody = $request->getContent();
            if (!empty($rawBody)) {
                // Получаем boundary из заголовка Content-Type
                preg_match('/boundary=(.+)$/', $request->header('Content-Type'), $matches);
                if (!empty($matches[1])) {
                    $boundary = trim($matches[1], '"');
                    $parts = explode("--$boundary", $rawBody);
                    
                    foreach ($parts as $part) {
                        if (strpos($part, 'Content-Disposition: form-data') !== false) {
                            // Извлекаем имя поля
                            preg_match('/name="([^"]+)"/', $part, $nameMatches);
                            if (!empty($nameMatches[1])) {
                                $fieldName = $nameMatches[1];
                                
                                // Пропускаем файлы, обрабатываем только текстовые поля
                                if (strpos($part, 'filename=') === false) {
                                    // Извлекаем значение поля (после двойного перевода строки)
                                    $valueStart = strpos($part, "\r\n\r\n");
                                    if ($valueStart !== false) {
                                        $fieldValue = trim(substr($part, $valueStart + 4));
                                        $inputData[$fieldName] = $fieldValue;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        Log::info('[AdminAccessory] Input data after processing', [
            'input_data' => $inputData,
            'has_media_file' => $request->hasFile('media'),
            'has_raw_media' => isset($_FILES['media']) || isset($inputData['media']),
            'files_info' => isset($_FILES['media']) ? [
                'name' => $_FILES['media']['name'] ?? null,
                'type' => $_FILES['media']['type'] ?? null,
                'size' => $_FILES['media']['size'] ?? null,
                'tmp_name' => $_FILES['media']['tmp_name'] ?? null,
                'error' => $_FILES['media']['error'] ?? null,
            ] : null
        ]);

        $accessory = Accessory::findOrFail($id);
        Log::info('[AdminAccessory] Found accessory', [
            'id' => $accessory->id,
            'name' => $accessory->name,
            'type' => $accessory->type,
            'image_url' => $accessory->image_url,
        ]);

        // Валидируем только те поля, которые были переданы в запросе
        $rules = [];
        if (isset($inputData['name'])) $rules['name'] = 'string|max:255';
        if (isset($inputData['type'])) $rules['type'] = 'in:frame,title,icon';
        if (isset($inputData['description'])) $rules['description'] = 'string';
        if (isset($inputData['price'])) $rules['price'] = 'integer|min:0';
        if (isset($inputData['is_rare'])) $rules['is_rare'] = 'boolean';
        if (isset($inputData['is_featured'])) $rules['is_featured'] = 'boolean';
        if (isset($inputData['is_active'])) $rules['is_active'] = 'boolean';
        if (isset($inputData['sort_order'])) $rules['sort_order'] = 'integer|min:0';

        $request->merge($inputData); // Добавляем распознанные данные в Request
        $validated = $request->validate($rules);

        Log::info('[AdminAccessory] Validated fields', ['validated' => $validated]);

        if (isset($validated['name'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        if (isset($validated['is_rare'])) $validated['is_rare'] = PgBool::raw($request->boolean('is_rare'));
        if (isset($validated['is_featured'])) $validated['is_featured'] = PgBool::raw($request->boolean('is_featured'));
        if (isset($validated['is_active'])) $validated['is_active'] = PgBool::raw($request->boolean('is_active'));
        if (isset($validated['sort_order'])) $validated['sort_order'] = $request->integer('sort_order');

        // Проверяем наличие файла напрямую через $_FILES, так как $request->hasFile() может не работать для PUT-запросов
        $hasMediaFile = isset($_FILES['media']) && $_FILES['media']['error'] === UPLOAD_ERR_OK && $_FILES['media']['size'] > 0;
        
        if ($hasMediaFile) {
            Log::info('[AdminAccessory] Processing media upload', [
                'original_name' => $_FILES['media']['name'],
                'type' => $_FILES['media']['type'],
                'size' => $_FILES['media']['size'],
            ]);
            
            // Создаем экземпляр UploadedFile из $_FILES
            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $_FILES['media']['tmp_name'],
                $_FILES['media']['name'],
                $_FILES['media']['type'],
                $_FILES['media']['error'],
                true // Устанавливаем в true, чтобы обойти проверку is_uploaded_file()
            );
            
            $result = $this->saveMediaFile($uploadedFile, $validated['name'] ?? $accessory->name);
            if ($result['error']) {
                Log::error('[AdminAccessory] Media save error', ['error' => $result['error']]);
                return response()->json(['ok' => false, 'message' => $result['error']], 422);
            }
            
            // Удаляем старый файл
            if ($accessory->image_url && str_starts_with($accessory->image_url, '/accessories/')) {
                $oldPath = public_path($accessory->image_url);
                Log::info('[AdminAccessory] Attempting to delete old file', ['path' => $oldPath, 'exists' => file_exists($oldPath)]);
                if (file_exists($oldPath)) {
                    $deleted = @unlink($oldPath);
                    Log::info('[AdminAccessory] Old file deletion result', ['success' => $deleted]);
                }
            } elseif ($accessory->image_url && str_starts_with($accessory->image_url, '/storage/accessories/')) {
                // Если файл был в storage, удаляем его оттуда
                $relativePath = substr($accessory->image_url, strlen('/storage/'));
                $oldPath = storage_path('app/public/' . $relativePath);
                Log::info('[AdminAccessory] Attempting to delete old file from storage', ['path' => $oldPath, 'exists' => file_exists($oldPath)]);
                if (file_exists($oldPath)) {
                    $deleted = @unlink($oldPath);
                    Log::info('[AdminAccessory] Old storage file deletion result', ['success' => $deleted]);
                }
            }
            
            $validated['image_url'] = $result['url'];
            Log::info('[AdminAccessory] New image URL set', ['url' => $result['url']]);
        } else {
            Log::info('[AdminAccessory] No media file in request, checking for image_url parameter');
            // Если файл не загружается, проверяем, передан ли параметр image_url
            $imageUrl = $request->input('image_url');
            if ($imageUrl !== null) {
                Log::info('[AdminAccessory] Using provided image_url', ['url' => $imageUrl]);
                $validated['image_url'] = $imageUrl;
            } else {
                Log::info('[AdminAccessory] No image_url provided, keeping current image');
                // Оставляем текущее значение image_url без изменений
                unset($validated['image_url']); // Не обновляем поле image_url
            }
        }

        Log::info('[AdminAccessory] Updating accessory with data', ['validated' => $validated]);
        
        // Только обновляем те поля, которые были переданы
        if (!empty($validated)) {
            $accessory->update($validated);
            Log::info('[AdminAccessory] Accessory updated successfully');
        } else {
            Log::info('[AdminAccessory] No fields to update');
        }

        return response()->json([
            'ok' => true,
            'message' => 'Аксессуар обновлён',
            'accessory' => $accessory->refresh(),
        ]);
    }

        public function destroy(Request $request, int $id): JsonResponse
    {
        $this->requireAdmin($request);
        $accessory = Accessory::findOrFail($id);
        
        // Удаляем связанные записи (foreign key constraints)
        DB::table('user_accessories')->where('accessory_id', $id)->delete();
        DB::table('user_equipped_accessories')->where('accessory_id', $id)->delete();
        
        $accessory->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Аксессуар удалён',
        ]);
    }
    
    /**
     * Display the specified accessory.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $this->requireAdmin($request);
        $accessory = Accessory::findOrFail($id);

        return response()->json([
            'accessory' => $accessory,
        ]);
    }

    public function bulkImport(Request $request): JsonResponse
    {
        $this->requireAdmin($request);
        $validated = $request->validate([
            'accessories' => 'required|array',
            'accessories.*.name' => 'required|string|max:255',
            'accessories.*.type' => 'required|in:frame,title,icon',
            'accessories.*.description' => 'nullable|string',
            'accessories.*.price' => 'required|integer|min:0',
            'accessories.*.image_url' => 'nullable|string|max:500',
            'accessories.*.is_rare' => 'boolean',
            'accessories.*.is_featured' => 'boolean',
            'accessories.*.is_active' => 'boolean',
            'accessories.*.sort_order' => 'integer|min:0',
        ]);

        $imported = [];
        foreach ($validated['accessories'] as $data) {
            $slug = Str::slug($data['name']);
            if (Accessory::where('slug', $slug)->exists()) continue;

            $accessory = Accessory::create([
                'name' => $data['name'],
                'slug' => $slug,
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'image_url' => $data['image_url'] ?? null,
                'is_rare' => PgBool::raw($data['is_rare'] ?? false),
                'is_featured' => PgBool::raw($data['is_featured'] ?? false),
                'is_active' => PgBool::raw($data['is_active'] ?? true),
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
            $imported[] = $accessory;
        }

        return response()->json([
            'ok' => true,
            'message' => 'Импортировано аксессуаров: ' . count($imported),
            'count' => count($imported),
        ]);
    }

    /**
     * Сохраняет медиафайл в public_html/accessories/ и возвращает URL или ошибку.
     */
    private function saveMediaFile($file, string $name): array
    {
        // Проверка типа
        $allowedTypes = ['image/png', 'image/jpeg', 'image/gif', 'video/mp4', 'video/webm'];
        $mime = $file->getMimeType();
        Log::info('[AdminAccessory] saveMediaFile start', [
            'original_name' => $file->getClientOriginalName(),
            'mime' => $mime,
            'size' => $file->getSize(),
            'real_path' => $file->getRealPath(),
            'is_valid' => $file->isValid(),
        ]);

        if (!in_array($mime, $allowedTypes)) {
            return ['error' => 'Недопустимый формат: ' . $mime . '. Допускаются PNG, JPG, GIF, MP4, WebM', 'url' => null];
        }

        // Проверка размера
        $isVideo = str_starts_with($mime, 'video/');
        $maxSize = $isVideo ? 10 * 1024 * 1024 : 5 * 1024 * 1024;
        if ($file->getSize() > $maxSize) {
            return ['error' => ($isVideo ? 'Видео' : 'Изображение') . ' должно быть не больше ' . ($isVideo ? '10' : '5') . ' МБ', 'url' => null];
        }

        if (!$file->isValid()) {
            return ['error' => 'Файл повреждён или не был загружен', 'url' => null];
        }

        // Определяем директорию
        $publicDir = public_path();
        $targetDir = $publicDir . DIRECTORY_SEPARATOR . 'accessories';
        
        Log::info('[AdminAccessory] public_path: ' . $publicDir);
        Log::info('[AdminAccessory] target dir: ' . $targetDir);
        Log::info('[AdminAccessory] target dir exists: ' . (is_dir($targetDir) ? 'yes' : 'no'));
        Log::info('[AdminAccessory] parent dir writable: ' . (is_writable(dirname($targetDir)) ? 'yes' : 'no'));

        // Создаём директорию если нет
        if (!is_dir($targetDir)) {
            $prevMask = umask(0); // Временно сбрасываем маску прав
            $mkdirResult = @mkdir($targetDir, 0755, true);
            umask($prevMask); // Восстанавливаем маску
            
            Log::info('[AdminAccessory] mkdir result: ' . ($mkdirResult ? 'ok' : 'fail'));
            if (!$mkdirResult) {
                $error = error_get_last();
                Log::error('[AdminAccessory] mkdir error: ' . ($error['message'] ?? 'unknown error'));
                
                // Пробуем создать через storage директорию как альтернативу
                $storageDir = storage_path('app/public/accessories');
                if (!is_dir($storageDir)) {
                    $storageMkdirResult = @mkdir($storageDir, 0755, true);
                    if ($storageMkdirResult) {
                        Log::info('[AdminAccessory] Using storage directory as fallback');
                        $targetDir = $storageDir;
                    } else {
                        return ['error' => 'Не удалось создать директорию: ' . ($error['message'] ?? 'неизвестная ошибка'), 'url' => null];
                    }
                } else {
                    Log::info('[AdminAccessory] Using existing storage directory as fallback');
                    $targetDir = $storageDir;
                }
            }
        }

        if (!is_writable($targetDir)) {
            Log::error('[AdminAccessory] target dir NOT writable! permissions: ' . substr(sprintf('%o', fileperms($targetDir)), -4));
            return ['error' => 'Директория недоступна для записи: ' . $targetDir, 'url' => null];
        }

        // Генерируем имя
        $extension = $file->getClientOriginalExtension() ?: 'png';
        $filename = Str::slug($name) . '_' . time() . '.' . $extension;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        // Перемещаем файл
        try {
            $file->move($targetDir, $filename);
        } catch (\Exception $e) {
            Log::error('[AdminAccessory] move() exception: ' . $e->getMessage());
            // Пробуем альтернативный способ
            try {
                $content = file_get_contents($file->getRealPath());
                if ($content === false) {
                    return ['error' => 'Не удалось прочитать загруженный файл', 'url' => null];
                }
                $written = file_put_contents($targetPath, $content);
                if ($written === false) {
                    return ['error' => 'Не удалось записать файл (file_put_contents)', 'url' => null];
                }
                Log::info('[AdminAccessory] file_put_contents succeeded, bytes: ' . $written);
            } catch (\Exception $e2) {
                Log::error('[AdminAccessory] fallback write exception: ' . $e2->getMessage());
                return ['error' => 'Ошибка при сохранении файла: ' . $e2->getMessage(), 'url' => null];
            }
        }

        $finalPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
        $exists = file_exists($finalPath);
        $size = $exists ? filesize($finalPath) : 0;
        
        Log::info('[AdminAccessory] file saved check', [
            'exists' => $exists ? 'yes' : 'NO!!!',
            'size' => $size,
            'path' => $finalPath,
        ]);

        if (!$exists || $size === 0) {
            return ['error' => 'Файл не был сохранён (пустой или отсутствует)', 'url' => null];
        }

        // Определяем URL в зависимости от того, где сохранили файл
        if (strpos($targetDir, storage_path()) === 0) {
            // Если файл сохранен в storage, то используем ссылку на /storage/
            return ['error' => null, 'url' => '/storage/accessories/' . $filename];
        } else {
            // Если файл сохранен в public, то используем ссылку на /accessories/
            return ['error' => null, 'url' => '/accessories/' . $filename];
        }
    }
}