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

        $query = Product::select($fields);

        // Filter by category
        if ($request->filled('category')) {
            $query->byCategory($request->category);
        }

        // Filter by tag
        if ($request->filled('tag')) {
            $query->byTag($request->tag);
        }

        if ($request->filled('search')) {
            $search = mb_strtolower($request->search, 'UTF-8');
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . $search . '%'])
                  ->orWhereRaw('LOWER(description) LIKE ?', ['%' . $search . '%']);
            });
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
    public function similar($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $similar = Product::select('id', 'name', 'img', 'price', 'rating')
            ->similar($product)
            ->get();

        return response()->json($similar);
    }

    /**
     * Download game installer — only for users who own the product in library.
     * Полностью проксирует файл через Laravel (без presign URL на B2).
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
        if (str_starts_with($ref, 'b2:')) {
            if (! B2DownloadStorage::isEnabled()) {
                return response()->json(['message' => 'Скачивание временно недоступно.'], 503);
            }
            $key = substr($ref, 3);
            if (! B2DownloadStorage::isValidKey($key)) {
                return response()->json(['message' => 'Некорректная ссылка на файл.'], 404);
            }
            if (! B2DownloadStorage::head($key)) {
                return response()->json(['message' => 'Файл не найден в хранилище.'], 404);
            }
            $filename = $product->download_name ?: ($product->name . '.exe');
            $filename = preg_replace('/[^\w\.\-()\s]/u', '_', $filename) ?: 'game-installer.exe';

            // Проксируем файл через Laravel вместо presign URL
            try {
                $auth = B2DownloadStorage::getAuthorization();
                if (!$auth) {
                    Log::error('[ProductDownload] B2 auth failed');
                    return response()->json(['message' => 'Ошибка авторизации B2.'], 500);
                }

                // Правильно кодируем путь (только символы вне ASCII, но не /)
                $encodedKey = implode('/', array_map('rawurlencode', explode('/', $key)));
                $downloadUrl = $auth['downloadUrl'] . '/file/sidequestproto/' . $encodedKey;
                
                Log::info('[ProductDownload] Fetching: ' . $downloadUrl);

                $response = Http::withHeaders([
                    'Authorization' => $auth['authorizationToken'],
                ])->timeout(300)->get($downloadUrl);

                if (!$response->ok()) {
                    Log::error('[ProductDownload] B2 failed: status=' . $response->status() . ' body=' . substr($response->body(), 0, 500));
                    return response()->json(['message' => 'Ошибка скачивания из B2: ' . $response->status()], 500);
                }

                return response($response->body(), 200, [
                    'Content-Type' => $response->header('Content-Type') ?: 'application/octet-stream',
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                    'Content-Length' => $response->header('Content-Length') ?: strlen($response->body()),
                    'Cache-Control' => 'private, no-cache',
                ]);
            } catch (\Throwable $e) {
                Log::error('[ProductDownload] Exception: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
                return response()->json(['message' => 'Ошибка при скачивании: ' . $e->getMessage()], 500);
            }
        }

        $blob = ImageStorage::resolveBlob($product->download_file);
        if (!$blob) {
            return response()->json(['message' => 'Файл установщика недоступен.'], 404);
        }

        $binary = base64_decode($blob->data, true);
        if ($binary === false) {
            return response()->json(['message' => 'Ошибка чтения файла.'], 500);
        }

        $filename = $product->download_name ?: ($product->name . '.exe');
        $filename = preg_replace('/[^\w\.\-()\s]/u', '_', $filename) ?: 'game-installer.exe';

        return response($binary, 200, [
            'Content-Type'        => $blob->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'private, no-cache',
        ]);
    }
}