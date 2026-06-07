<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

        // Обработка медиафайла
        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $allowedTypes = ['image/png', 'image/jpeg', 'image/gif', 'video/mp4', 'video/webm'];
            
            if (!in_array($file->getMimeType(), $allowedTypes)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Недопустимый формат файла. Допускаются PNG, JPG, GIF, MP4, WebM',
                ], 422);
            }
            
            // Проверка размера
            $maxSizeImage = 5 * 1024 * 1024; // 5 МБ
            $maxSizeVideo = 10 * 1024 * 1024; // 10 МБ
            $isVideo = str_starts_with($file->getMimeType(), 'video/');
            $maxSize = $isVideo ? $maxSizeVideo : $maxSizeImage;
            
            if ($file->getSize() > $maxSize) {
                return response()->json([
                    'ok' => false,
                    'message' => $isVideo 
                        ? 'Видео должно быть не больше 10 МБ'
                        : 'Изображение должно быть не больше 5 МБ',
                ], 422);
            }
            
            // Генерация уникального имени
            $extension = $file->getClientOriginalExtension();
            $filename = Str::slug($validated['name']) . '_' . time() . '.' . $extension;
            
            // Сохраняем напрямую в public_html/accessories (обход storage symlink)
            $accessoriesDir = public_path('accessories');
            if (!is_dir($accessoriesDir)) {
                @mkdir($accessoriesDir, 0755, true);
            }
            $file->move($accessoriesDir, $filename);
            $validated['image_url'] = '/accessories/' . $filename;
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

        if (isset($validated['is_rare'])) {
            $validated['is_rare'] = $request->boolean('is_rare');
        }
        if (isset($validated['is_featured'])) {
            $validated['is_featured'] = $request->boolean('is_featured');
        }
        if (isset($validated['is_active'])) {
            $validated['is_active'] = $request->boolean('is_active');
        }
        if (isset($validated['sort_order'])) {
            $validated['sort_order'] = $request->integer('sort_order');
        }

        // Обработка медиафайла при обновлении
        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $allowedTypes = ['image/png', 'image/jpeg', 'image/gif', 'video/mp4', 'video/webm'];
            
            if (!in_array($file->getMimeType(), $allowedTypes)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Недопустимый формат файла. Допускаются PNG, JPG, GIF, MP4, WebM',
                ], 422);
            }
            
            // Проверка размера
            $maxSizeImage = 5 * 1024 * 1024; // 5 МБ
            $maxSizeVideo = 10 * 1024 * 1024; // 10 МБ
            $isVideo = str_starts_with($file->getMimeType(), 'video/');
            $maxSize = $isVideo ? $maxSizeVideo : $maxSizeImage;
            
            if ($file->getSize() > $maxSize) {
                return response()->json([
                    'ok' => false,
                    'message' => $isVideo 
                        ? 'Видео должно быть не больше 10 МБ'
                        : 'Изображение должно быть не больше 5 МБ',
                ], 422);
            }
            
            // Генерация уникального имени
            $extension = $file->getClientOriginalExtension();
            $filename = Str::slug($validated['name'] ?? $accessory->name) . '_' . time() . '.' . $extension;
            
            // Сохраняем напрямую в public_html/accessories (обход storage symlink)
            $accessoriesDir = public_path('accessories');
            if (!is_dir($accessoriesDir)) {
                @mkdir($accessoriesDir, 0755, true);
            }
            $file->move($accessoriesDir, $filename);
            
            // Удаляем старый файл если есть
            if ($accessory->image_url && str_starts_with($accessory->image_url, '/accessories/')) {
                $oldPath = public_path($accessory->image_url);
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }
            
            $validated['image_url'] = '/accessories/' . $filename;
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

        return response()->json([
            'ok' => true,
            'message' => 'Аксессуар удалён',
        ]);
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
            
            $exists = Accessory::where('slug', $slug)->exists();
            if ($exists) {
                continue;
            }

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
}
