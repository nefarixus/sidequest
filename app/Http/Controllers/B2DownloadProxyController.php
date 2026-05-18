<?php

namespace App\Http\Controllers;

use App\Services\B2DownloadStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class B2DownloadProxyController extends Controller
{
    /**
     * Скачивание файла с B2 через прокси Laravel.
     * Прокси получает подписанную ссылку от B2 и перенаправляет (302) пользователя.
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

        // Получаем подписанную ссылку на скачивание
        $downloadUrl = B2DownloadStorage::presignGet($key, $downloadName, 3600);

        if (empty($downloadUrl)) {
            return response()->json(['message' => 'Не удалось получить ссылку на файл.'], 500);
        }

        // Редиректим пользователя напрямую на B2 (с подписанной ссылкой)
        return redirect()->away($downloadUrl);
    }
}