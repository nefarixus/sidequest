<?php

namespace App\Http\Controllers;

use App\Services\B2DownloadStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

class B2DownloadProxyController extends Controller
{
    /**
     * Скачивание файла с B2 через прокси Laravel (обход CORS)
     *
     * @param Request $request
     * @param string $key
     * @return StreamedResponse|\Illuminate\Http\Response
     */
    public function download(Request $request, string $key)
    {
        // Проверяем, является ли пользователь авторизованным администратором или имеет право скачивать
        $user = $request->user('sanctum');
        
        // Для всех авторизованных пользователей разрешаем скачивание
        if (!$user) {
            return response()->json(['message' => 'Необходима авторизация.'], 401);
        }

        // Проверяем, является ли ключ допустимым
        if (!B2DownloadStorage::isValidKey($key)) {
            return response()->json(['message' => 'Недопустимый ключ файла.'], 400);
        }

        // Получаем информацию о файле в B2
        $head = B2DownloadStorage::head($key);
        if (!$head) {
            return response()->json(['message' => 'Файл не найден в B2.'], 404);
        }

        // Генерируем предварительную подписанную ссылку для получения файла
        $downloadUrl = B2DownloadStorage::presignGet($key, basename($key), 3600);

        // Получаем поток ответа от B2
        $response = Http::withOptions(['stream' => true])
            ->get($downloadUrl);

        if (!$response->ok()) {
            return response()->json(['message' => 'Ошибка получения файла из B2.'], 500);
        }

        // Получаем ресурс потока тела ответа
        $responseBody = $response->body();

        // Создаем потоковый ответ
        return new StreamedResponse(function () use ($responseBody) {
            // Устанавливаем размер буфера (8KB)
            $chunkSize = 8 * 1024;
            
            // Читаем данные порциями и отправляем их клиенту
            while (!feof($responseBody)) {
                $buffer = fread($responseBody, $chunkSize);
                if ($buffer === false) {
                    break;
                }
                
                echo $buffer;
                
                // Принудительно отправляем данные клиенту
                if (ob_get_level()) {
                    ob_flush();
                }
                flush();
            }
            
            fclose($responseBody);
        }, 200, [
            'Content-Type' => $head['ContentType'] ?? 'application/octet-stream',
            'Content-Length' => $head['ContentLength'],
            'Cache-Control' => 'private, max-age=3600',
            'Content-Disposition' => 'attachment; filename="' . basename($key) . '"',
            'Accept-Ranges' => 'none', // B2 не поддерживает частичные запросы
        ]);
    }
}