    public function update(Request $request, int $id): JsonResponse
    {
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
        if (isset($inputData['type'])) $rules['type'] = 'in:frame,title,avatar_overlay,icon';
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

        if (isset($validated['is_rare'])) $validated['is_rare'] = $request->boolean('is_rare');
        if (isset($validated['is_featured'])) $validated['is_featured'] = $request->boolean('is_featured');
        if (isset($validated['is_active'])) $validated['is_active'] = $request->boolean('is_active');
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