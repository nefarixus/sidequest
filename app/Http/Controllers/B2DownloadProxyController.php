<?php

namespace App\Http\Controllers;

use App\Services\B2DownloadStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class B2DownloadProxyController extends Controller
{
    /**
     * Скачивание файла с B2 через прокси Laravel.
     * Проксирует файл напрямую через Laravel (без redirect).
     */
    public function download(Request $request, string $key)
    {
        $user = $request->user('sanctum');

        if (!$user) {
            return response()->json(['message' => 'Необходима авторизация.'], 401);
        }

        if (!B2DownloadStorage::isValidKey($key)) {
            return response()->json(['message' => 'Недопустимый ключ файла.'], 400);
        }

        $downloadName = basename(str_replace('\\', '/', $key));

        // Получаем URL и токен отдельно (токен в заголовке)
        $downloadData = B2DownloadStorage::getDownloadData($key, 3600);

        if (empty($downloadData['url']) || empty($downloadData['token'])) {
            return response()->json(['message' => 'Не удалось получить ссылку на файл.'], 500);
        }

        // Проксируем файл через Laravel (не редиректим)
        try {
            $response = Http::timeout(300)
                ->withHeaders([
                    'Accept' => 'application/octet-stream',
                    'Authorization' => $downloadData['token'],
                ])
                ->get($downloadData['url']);

            if (!$response->ok()) {
                Log::error('[B2DownloadProxy] Failed to download: ' . $downloadData['url']);
                return response()->json(['message' => 'Ошибка скачивания файла.'], 500);
            }

            return response($response->body())
                ->header('Content-Type', $response->header('Content-Type') ?? 'application/octet-stream')
                ->header('Content-Disposition', 'attachment; filename="' . $downloadName . '"')
                ->header('Content-Length', $response->header('Content-Length') ?? strlen($response->body()));
        } catch (\Exception $e) {
            Log::error('[B2DownloadProxy] Exception: ' . $e->getMessage());
            return response()->json(['message' => 'Ошибка при скачивании: ' . $e->getMessage()], 500);
        }
    }
}