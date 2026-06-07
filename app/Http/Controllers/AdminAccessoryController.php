<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'image_url' => 'nullable|string|max:500',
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
            'image_url' => 'nullable|string|max:500',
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
