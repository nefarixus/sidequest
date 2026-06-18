<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Services\B2DownloadStorage;
use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class ProductController extends Controller
{
    /**
     * Display a listing of products.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $fields = ['id', 'name', 'img', 'price', 'rating'];

        if ($request->filled('search')) {
            $fields[] = 'description';
        }

        $query = Product::select($fields)->whereBool('is_active', true);

        // Filter by categories (multiple)
        if ($request->filled('categories')) {
            $categories = is_array($request->categories) ? $request->categories : explode(',', $request->categories);
            $query->byCategories(array_filter($categories));
        } elseif ($request->filled('category')) {
            // Legacy: single category
            $query->byCategory($request->category);
        }

        // Filter by tags (multiple)
        if ($request->filled('tags')) {
            $tags = is_array($request->tags) ? $request->tags : explode(',', $request->tags);
            $query->byTags(array_filter($tags));
        } elseif ($request->filled('tag')) {
            // Legacy: single tag
            $query->byTag($request->tag);
        }

        if ($request->filled('search')) {
            $search = mb_strtolower($request->search, 'UTF-8');
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . $search . '%'])
                  ->orWhereRaw('LOWER(description) LIKE ?', ['%' . $search . '%']);
            });
        }

        // Hide products already in user's library (works even on public routes via Bearer token)
        // Pass ?include_library=1 to show owned products as well (e.g. home page slider)
        if (!$request->boolean('include_library')) {
            $user = auth('sanctum')->user();
            if ($user) {
                $ownedIds = $user->products()->pluck('products.id')->all();
                if (!empty($ownedIds)) {
                    $query->whereNotIn('id', $ownedIds);
                }
            }
        }

        $sort = $request->get('sort');
        if ($sort === 'rating_desc') {
            $query->orderByDesc('rating')->orderBy('name');
        } elseif ($sort === 'price_asc') {
            $query->orderBy('price')->orderBy('name');
        } elseif ($sort === 'price_desc') {
            $query->orderByDesc('price')->orderBy('name');
        } elseif ($sort === 'name_asc') {
            $query->orderBy('name');
        } else {
            $query->orderBy('id');
        }

        return response()->json($query->get());
    }

    /**
     * Display the specified product.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $product = Product::with('categories:id,name,slug', 'tags:id,name,slug,color')->find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        return response()->json($product);
    }

    /**
     * Get similar products for a given product.
     */
    public function similar(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $query = Product::select('id', 'name', 'img', 'price', 'rating')
            ->similar($product);

        // Hide products already in user's library (works even on public routes via Bearer token)
        $user = auth('sanctum')->user();
        if ($user) {
            $ownedIds = $user->products()->pluck('products.id')->all();
            if (!empty($ownedIds)) {
                $query->whereNotIn('id', $ownedIds);
            }
        }

        return response()->json($query->get());
    }

    /**
     * Download game installer — only for users who own the product in library.
     * Отдаёт файл с локального диска storage/app/downloads/.
     */
    public function download(Request $request, int $id)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Войдите в аккаунт.'], 401);
        }

        $product = Product::find($id);
        if (!$product) {
            return response()->json(['message' => 'Игра не найдена.'], 404);
        }

        if (!$product->download_file) {
            return response()->json(['message' => 'Установщик для этой игры ещё не загружен.'], 404);
        }

        $owns = $user->products()->where('products.id', $id)->exists();
        if (!$owns) {
            return response()->json(['message' => 'Сначала получите игру в библиотеку.'], 403);
        }

        $ref = $product->download_file;
        $filename = $product->download_name ?: ($product->name . '.zip');
        $filename = preg_replace('/[^\w\.\-()\s]/u', '_', $filename) ?: 'game-installer.zip';

        // Новый формат: local:product-downloads/имя_файла.zip
        // Старый формат b2:product-downloads/имя_файла.zip — тоже поддерживаем, ищем по basename
        if (str_starts_with($ref, 'b2:') || str_starts_with($ref, 'local:')) {
            $key = substr($ref, strpos($ref, ':') + 1);
            $diskName = basename(str_replace('\\', '/', $key));
            $localPath = storage_path('app/downloads/' . $diskName);

            if (!file_exists($localPath)) {
                Log::error('[ProductDownload] File not found on disk: ' . $localPath);
                return response()->json(['message' => 'Файл установщика не найден на сервере.'], 404);
            }

            return response()->download($localPath, $filename, [
                'Cache-Control' => 'private, no-cache',
            ]);
        }

        // Старый формат (base64 в БД)
        $blob = ImageStorage::resolveBlob($ref);
        if (!$blob) {
            return response()->json(['message' => 'Файл установщика недоступен.'], 404);
        }

        $binary = base64_decode($blob->data, true);
        if ($binary === false) {
            return response()->json(['message' => 'Ошибка чтения файла.'], 500);
        }

        return response($binary, 200, [
            'Content-Type'        => $blob->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'private, no-cache',
        ]);
    }
}