<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminAccessoryController extends Controller
{
    public function index(): JsonResponse
    {
        $accessories = Accessory::orderBy('sort_order')->orderBy('id')->get();
        return response()->json([
            'accessories' => $accessories,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Log::info('[AdminAccessory] STORE request', [
            'method' => $request->method(),
            'has_file' => $request->hasFile('media') ? 'YES' : 'NO',
            'all_files' => array_keys($request->allFiles()),
            'content_type' => $request->header('Content-Type'),
            'all_input' => $request->except(['media']),
        ]);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:frame,title,avatar_overlay,icon,effect',
            'description' => 'nullable|string',
            'price' => 'required|integer|min:0',
            'is_rare' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_rare'] = $request->boolean('is_rare', false);
        $validated['is_featured'] = $request->boolean('is_featured', false);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = $request->integer('sort_order', 0);
        $validated['image_url'] = null;

        if ($request->hasFile('media')) {
            $result = $this->saveMediaFile($request->file('media'), $validated['name']);
            if ($result['error']) {
                return response()->json(['ok' => false, 'message' => $result['error']], 422);
            }
            $validated['image_url'] = $result['url'];
        }

        $accessory = Accessory::create($validated);

        return response()->json([
            'ok' => true,
            'message' => 'Аксессуар создан',
            'accessory' => $accessory,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        Log::info('[AdminAccessory] UPDATE request id=' . $id, [
            'method' => $request->method(),
            'has_file' => $request->hasFile('media') ? 'YES' : 'NO',
            'all_files' => array_keys($request->allFiles()),
            'content_type' => $request->header('Content-Type'),
        ]);

        $accessory = Accessory::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:frame,title,avatar_overlay,icon,effect',
            'description' => 'nullable|string',
            'price' => 'sometimes|integer|min:0',
            'is_rare' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        if (isset($validated['name'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        if (isset($validated['is_rare'])) $validated['is_rare'] = $request->boolean('is_rare');
        if (isset($validated['is_featured'])) $validated['is_featured'] = $request->boolean('is_featured');
        if (isset($validated['is_active'])) $validated['is_active'] = $request->boolean('is_active');
        if (isset($validated['sort_order'])) $validated['sort_order'] = $request->integer('sort_order');

        if ($request->hasFile('media')) {
            $result = $this->saveMediaFile($request->file('media'), $validated['name'] ?? $accessory->name);
            if ($result['error']) {
                return response()->json(['ok' => false, 'message' => $result['error']], 422);
            }
            
            // Удаляем старый файл
            if ($accessory->image_url && str_starts_with($accessory->image_url, '/accessories/')) {
                $oldPath = public_path($accessory->image_url);
                if (file_exists($oldPath)) @unlink($oldPath);
            }
            
            $validated['image_url'] = $result['url'];
        }

        $accessory->update($validated);

        return response()->json([
            'ok' => true,
            'message' => 'Аксессуар обновлён',
            'accessory' => $accessory,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $accessory = Accessory::findOrFail($id);
        $accessory->delete();
        return response()->json(['ok' => true, 'message' => 'Аксессуар удалён']);
    }

    public function bulkImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'accessories' => 'required|array',
            'accessories.*.name' => 'required|string|max:255',
            'accessories.*.type' => 'required|in:frame,title,avatar_overlay,icon,effect',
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
                'is_rare' => $data['is_rare'] ?? false,
                'is_featured' => $data['is_featured'] ?? false,
                'is_active' => $data['is_active'] ?? true,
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

        // Создаём директорию если нет
        if (!is_dir($targetDir)) {
            $mkdirResult = @mkdir($targetDir, 0755, true);
            Log::info('[AdminAccessory] mkdir result: ' . ($mkdirResult ? 'ok' : 'fail'));
            if (!$mkdirResult) {
                $error = error_get_last();
                return ['error' => 'Не удалось создать директорию: ' . ($error['message'] ?? 'неизвестная ошибка'), 'url' => null];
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

        return ['error' => null, 'url' => '/accessories/' . $filename];
    }
}