<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LibraryController extends Controller
{
    /**
     * Get the authenticated user's library.
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                Log::warning('[Library] index called but user is null');
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            Log::info('[Library] Fetching library for user ID: ' . $user->id . ' login: ' . $user->login);

            $library = $user->products()
                ->select('products.id', 'products.name', 'products.img', 'products.price', 'products.rating', 'products.download_file', 'products.download_name')
                ->get()
                ->map(function ($product) {
                    $product->setAttribute('has_download', !empty($product->download_file));
                    $product->makeHidden('download_file');
                    return $product;
                });

            Log::info('[Library] Found ' . $library->count() . ' items for user ' . $user->id);

            return response()->json($library);
        } catch (\Throwable $e) {
            Log::error('[Library] index error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'message' => 'Ошибка сервера при загрузке библиотеки: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Legacy endpoint: direct library add is disabled in points system.
     * Use /api/checkout to receive a game for points.
     */
    public function store(Request $request)
    {
        return response()->json([
            'message' => 'Прямое добавление отключено. Получайте игры через списание баллов.'
        ], 400);
    }
}
