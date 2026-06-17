<?php

namespace App\Http\Controllers;

use App\Services\CacheService;
use App\Models\News;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Review;
use App\Services\ImageStorage;
use App\Services\PostgresSequenceService;
use App\Support\PgBool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    private function requireAdmin(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'admin') {
            abort(403, 'Доступ запрещён. Требуются права администратора.');
        }
        return $user;
    }

    /**
     * List all products (including soft-deleted) with filtering and sorting.
     */
    public function products(Request $request)
    {
        $this->requireAdmin($request);

        $perPage = $request->get('per_page', 20); // По умолчанию 20 товаров на страницу
        $query = Product::withTrashed()
            ->with('categories:id,name')
            ->select('id', 'name', 'img', 'price', 'rating', 'deleted_at', 'created_at');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('status')) {
            if ($request->status === 'active')  $query->whereNull('deleted_at');
            if ($request->status === 'deleted') $query->whereNotNull('deleted_at');
        }

        $sort = $request->get('sort', 'id_desc');
        match ($sort) {
            'name_asc'    => $query->orderBy('name'),
            'name_desc'   => $query->orderByDesc('name'),
            'price_asc'   => $query->orderBy('price'),
            'price_desc'  => $query->orderByDesc('price'),
            'rating_desc' => $query->orderByDesc('rating'),
            default       => $query->orderByDesc('id'),
        };

        $paginator = $query->paginate($perPage);
        
        $products = $paginator->getCollection()->map(function ($product) {
            $product->category_names = $product->categories->pluck('name')->toArray();
            unset($product->categories);
            return $product;
        });

        return response()->json([
            'data' => $products,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ]);
    }

    public function product(Request $request, $id)
    {
        $this->requireAdmin($request);

        $product = Product::withTrashed()
            ->with(['categories:id,name', 'tags:id,name'])
            ->find($id);

        if (!$product) {
            return response()->json(['message' => 'Продукт не найден.'], 404);
        }

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'img' => $product->img,
            'download_name' => $product->download_name,
            'category_id' => $product->categories->first()?->id ?? null,
            'tag_ids' => $product->tags->pluck('id')->toArray(),
        ]);
    }

    /**
     * Заглушка: presigned-загрузка больше не используется.
     */
    public function presignProductDownload(Request $request)
    {
        $this->requireAdmin($request);
        return response()->json([
            'message' => 'Используйте прямую загрузку файла на сервер.',
            'use_direct_upload' => true,
        ], 410);
    }

    /**
     * Загрузить установщик на локальный диск (storage/app/downloads).
     * Вызывается напрямую с фронта на Beget (минуя Vercel), чтобы обойти лимит 4.5MB.
     * Возвращает ключ для сохранения в БД через storeProduct.
     */
    public function uploadInstallerToB2(Request $request)
    {
        $this->requireAdmin($request);

        $request->validate([
            'file' => 'required|file|mimes:exe,zip,rar,7z|max:524288000',
        ], [
            'file.required' => 'Файл не был отправлен.',
            'file.mimes'    => 'Допустимые расширения: exe, zip, rar, 7z.',
            'file.max'      => 'Максимальный размер файла — 500 МБ.',
        ]);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
        $diskName = Str::ulid() . '_' . $safeName;
        $key = 'product-downloads/' . $diskName;

        $dir = storage_path('app/downloads');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file->move($dir, $diskName);

        Log::info('[Admin] Installer uploaded locally: key=' . $key . ' name=' . $originalName . ' size=' . $file->getSize());

        return response()->json([
            'key'           => $key,
            'original_name' => $originalName,
            'size'          => $file->getSize(),
        ], 201);
    }

    /**
     * Store a new product with image upload (via ImageKit or local).
     */
    public function storeProduct(Request $request)
    {
        $this->requireAdmin($request);

        $request->validate([
            'name'             => 'required|string|max:255',
            'description'      => 'nullable|string',
            'price'            => 'required|integer|min:0',
            'category_id'      => 'nullable|exists:categories,id',
            'tag_ids'          => 'nullable|array',
            'tag_ids.*'        => 'exists:tags,id',
            'img_file'         => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'download_file'    => 'nullable|file|mimes:exe,zip,rar,7z|max:524288000',
            'download_b2_key'  => 'nullable|string|max:384',
            'download_name'    => 'nullable|string|max:255',
        ], [
            'name.required'     => 'Укажите название товара.',
            'price.required'    => 'Укажите стоимость в баллах.',
            'price.integer'     => 'Стоимость должна быть целым числом баллов.',
            'price.min'         => 'Стоимость не может быть отрицательной.',
            'img_file.required' => 'Выберите файл обложки.',
            'img_file.image'    => 'Файл должен быть изображением.',
            'img_file.mimes'    => 'Допустимые форматы: jpg, jpeg, png, webp, gif.',
            'img_file.max'      => 'Максимальный размер файла — 5 МБ.',
            'download_file.mimes' => 'Установщик: exe, zip, rar или 7z.',
            'download_file.max' => 'Максимальный размер файла — 500 МБ.',
        ]);

        $hasLocalFile = $request->hasFile('download_file');
        $hasB2Key = $request->filled('download_b2_key');

        if (!$hasLocalFile && !$hasB2Key) {
            throw ValidationException::withMessages([
                'download_file' => ['Выберите файл установщика или загрузите его заранее.'],
            ]);
        }

        $downloadRef  = null;
        $downloadName = null;

        if ($request->hasFile('download_file')) {
            $file = $request->file('download_file');
            
            $maxFileSize = 500 * 1024 * 1024;
            if ($file->getSize() > $maxFileSize) {
                throw ValidationException::withMessages([
                    'download_file' => ['Максимальный размер файла — 500 МБ.'],
                ]);
            }

            $originalName = $file->getClientOriginalName();
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
            $diskName = Str::ulid() . '_' . $safeName;
            $key = 'product-downloads/' . $diskName;

            $dir = storage_path('app/downloads');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $file->move($dir, $diskName);

            $downloadRef  = 'local:' . $key;
            $downloadName = $originalName;
        } elseif ($request->filled('download_b2_key')) {
            $key = $request->input('download_b2_key');
            $fullRef = 'local:' . $key;
            if (strlen($fullRef) > 500) {
                $fullRef = substr($fullRef, 0, 500);
            }
            $downloadRef  = $fullRef;
            $downloadName = $request->input('download_name') ?: basename(str_replace('\\', '/', $key));
            Log::info('[Admin] Product with pre-uploaded key: ' . $key);
        }

        try {
            $imgRef = ImageStorage::storeFromUpload($request->file('img_file'));
        } catch (\Exception $e) {
            Log::error('[Admin] ImageStorage failed: ' . $e->getMessage());
            return response()->json(['message' => 'Ошибка при сохранении изображения: ' . $e->getMessage()], 500);
        }

        try {
            $product = Product::create([
                'name'          => $request->input('name'),
                'description'   => $request->input('description') ?: null,
                'price'         => max(0, (int) $request->input('price')),
                'img'           => $imgRef,
                'download_file' => $downloadRef,
                'download_name' => $downloadName,
                'rating'        => 0.00,
            ]);
        } catch (\Exception $e) {
            Log::error('[Admin] Product create failed: ' . $e->getMessage());
            return response()->json(['message' => 'Ошибка при создании товара: ' . $e->getMessage()], 500);
        }

        try {
            if ($request->filled('category_id')) {
                $product->categories()->sync([$request->input('category_id')]);
            }
            if ($request->filled('tag_ids')) {
                $product->tags()->sync($request->input('tag_ids'));
            }
        } catch (\Exception $e) {
            Log::error('[Admin] Category/tag sync failed: ' . $e->getMessage());
        }

        Log::info('[Admin] Product created: id=' . $product->id . ' name=' . $product->name);

        // Invalidate cache
        CacheService::invalidateAll();

        return response()->json([
            'message' => 'Товар добавлен (id ' . $product->id . ').',
            'product' => $product,
        ], 201);
    }

    public function destroyProduct(Request $request, $id)
    {
        $this->requireAdmin($request);
        $product = Product::withTrashed()->find($id);
        if (!$product) return response()->json(['message' => 'Продукт не найден.'], 404);
        $product->delete();
        Log::info('[Admin] Product soft-deleted: id=' . $id);
        
        // Invalidate cache
        CacheService::invalidateAll();

        return response()->json(['message' => 'Продукт удалён.']);
    }

    public function restoreProduct(Request $request, $id)
    {
        $this->requireAdmin($request);
        $product = Product::withTrashed()->find($id);
        if (!$product) return response()->json(['message' => 'Продукт не найден.'], 404);
        $product->restore();
        Log::info('[Admin] Product restored: id=' . $id);
        
        // Invalidate cache
        CacheService::invalidateAll();

        return response()->json(['message' => 'Продукт восстановлен.']);
    }

    /**
     * Update an existing product (including installer update).
     */
    public function updateProduct(Request $request, $id)
    {
        $this->requireAdmin($request);

        $product = Product::withTrashed()->find($id);
        if (!$product) return response()->json(['message' => 'Продукт не найден.'], 404);

        $request->validate([
            'name'             => 'sometimes|string|max:255',
            'description'      => 'nullable|string',
            'price'            => 'sometimes|integer|min:0',
            'category_id'      => 'nullable|exists:categories,id',
            'tag_ids'          => 'nullable|array',
            'tag_ids.*'        => 'exists:tags,id',
            'img_file'         => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'download_file'    => 'nullable|file|mimes:exe,zip,rar,7z|max:524288000',
            'download_b2_key'  => 'nullable|string|max:384',
            'download_name'    => 'nullable|string|max:255',
        ]);

        $hasLocalFile = $request->hasFile('download_file');
        $hasB2Key = $request->filled('download_b2_key');

        // Handle new installer upload
        if ($hasLocalFile) {
            $file = $request->file('download_file');
            
            $maxFileSize = 500 * 1024 * 1024;
            if ($file->getSize() > $maxFileSize) {
                return response()->json(['message' => 'Максимальный размер файла — 500 МБ.'], 422);
            }

            $originalName = $file->getClientOriginalName();
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
            $diskName = Str::ulid() . '_' . $safeName;
            $key = 'product-downloads/' . $diskName;

            $dir = storage_path('app/downloads');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $file->move($dir, $diskName);

            $product->download_file = 'local:' . $key;
            $product->download_name = $originalName;
        } elseif ($hasB2Key) {
            $key = $request->input('download_b2_key');
            $fullRef = 'local:' . $key;
            if (strlen($fullRef) > 500) {
                $fullRef = substr($fullRef, 0, 500);
            }
            $product->download_file = $fullRef;
            $product->download_name = $request->input('download_name') ?: basename(str_replace('\\', '/', $key));
        }

        // Handle image update
        if ($request->hasFile('img_file')) {
            try {
                $imgRef = ImageStorage::storeFromUpload($request->file('img_file'));
                $product->img = $imgRef;
            } catch (\Exception $e) {
                return response()->json(['message' => 'Ошибка при сохранении изображения: ' . $e->getMessage()], 500);
            }
        }

        // Update basic fields
        if ($request->has('name')) $product->name = $request->input('name');
        if ($request->has('description')) $product->description = $request->input('description');
        if ($request->has('price')) $product->price = max(0, (int) $request->input('price'));

        $product->save();

        // Update categories and tags
        try {
            if ($request->has('category_id')) {
                $catId = $request->input('category_id');
                $product->categories()->sync($catId ? (is_array($catId) ? $catId : [$catId]) : []);
            } else {
                $product->categories()->sync([]);
            }
            
            if ($request->has('tag_ids')) {
                $tagIds = $request->input('tag_ids', []);
                $product->tags()->sync(is_array($tagIds) ? $tagIds : []);
            } else {
                $product->tags()->sync([]);
            }
        } catch (\Exception $e) {
            Log::error('[Admin] Category/tag sync failed: ' . $e->getMessage());
        }

        Log::info('[Admin] Product updated: id=' . $product->id . ' name=' . $product->name);

        // Invalidate cache
        CacheService::invalidateAll();

        return response()->json([
            'message' => 'Товар обновлён.',
            'product' => $product->fresh(),
        ]);
    }

    public function productsCount()
    {
        return response()->json(['total' => Product::count()]);
    }

    // ---- Users ----
    public function users(Request $request)
    {
        $this->requireAdmin($request);
        $query = User::select('id', 'login', 'email', 'role', 'vk_id', 'created_at');
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('login', 'like', '%' . $s . '%')
                  ->orWhere('email', 'like', '%' . $s . '%');
            });
        }
        if ($request->filled('role') && in_array($request->role, ['user', 'admin'])) {
            $query->where('role', $request->role);
        }
        $sort = $request->get('sort', 'id_desc');
        match ($sort) {
            'login_asc'  => $query->orderBy('login'),
            'login_desc' => $query->orderByDesc('login'),
            'date_asc'   => $query->orderBy('created_at'),
            default      => $query->orderByDesc('id'),
        };
        $users = $query->withCount(['products as library_count'])->get();
        return response()->json($users);
    }

    public function updateUserRole(Request $request, $id)
    {
        $admin = $this->requireAdmin($request);
        if ($admin->id == $id) return response()->json(['message' => 'Нельзя изменить свою роль.'], 400);
        $request->validate(['role' => 'required|in:user,admin']);
        $user = User::find($id);
        if (!$user) return response()->json(['message' => 'Пользователь не найден.'], 404);
        $user->update(['role' => $request->role]);
        Log::info('[Admin] User role changed: id=' . $id . ' -> ' . $request->role);
        
        // Invalidate cache
        CacheService::invalidateAll();
        
        return response()->json(['message' => 'Роль обновлена.']);
    }

    public function destroyUser(Request $request, $id)
    {
        $admin = $this->requireAdmin($request);
        if ($admin->id == $id) return response()->json(['message' => 'Нельзя удалить себя.'], 400);
        $user = User::find($id);
        if (!$user) return response()->json(['message' => 'Пользователь не найден.'], 404);
        
        // Удаляем связанные записи перед удалением пользователя (foreign keys)
        DB::transaction(function () use ($user) {
            // Удаляем заказы и их позиции
            $orderIds = $user->orders()->pluck('id');
            if ($orderIds->isNotEmpty()) {
                DB::table('order_items')->whereIn('order_id', $orderIds)->delete();
                DB::table('orders')->whereIn('id', $orderIds)->delete();
            }
            // Удаляем остальные связанные записи
            DB::table('notifications')->where('user_id', $user->id)->delete();
            DB::table('reviews')->where('user_id', $user->id)->delete();
            DB::table('user_products')->where('user_id', $user->id)->delete();
            DB::table('favorites')->where('user_id', $user->id)->delete();
            DB::table('user_daily_quests')->where('user_id', $user->id)->delete();
            DB::table('user_achievements')->where('user_id', $user->id)->delete();
            DB::table('user_accessories')->where('user_id', $user->id)->delete();
            DB::table('user_equipped_accessories')->where('user_id', $user->id)->delete();
            
            $user->delete();
        });
        
        Log::info('[Admin] User deleted: id=' . $id);
        
        // Invalidate cache
        CacheService::invalidateAll();
        
        return response()->json(['message' => 'Пользователь удалён.']);
    }

    // ---- Reviews ----
    public function reviews(Request $request)
    {
        $this->requireAdmin($request);
        $query = Review::with('user:id,login', 'product:id,name')
            ->orderByDesc('created_at');
        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('body', 'like', '%' . $s . '%')
                  ->orWhereHas('user', fn ($u) => $u->where('login', 'like', '%' . $s . '%'))
                  ->orWhereHas('product', fn ($p) => $p->where('name', 'like', '%' . $s . '%'));
            });
        }
        if ($request->filled('rating')) $query->where('rating', (int) $request->rating);
        $reviews = $query->get()->map(fn ($r) => [
            'id' => $r->id, 'rating' => $r->rating, 'body' => $r->body,
            'status' => $r->status, 'created_at' => $r->created_at->format('d.m.Y'),
            'user_login' => $r->user?->login ?? '—',
            'product_name' => $r->product?->name ?? '—', 'product_id' => $r->product_id,
        ]);
        return response()->json($reviews);
    }

    public function updateReviewStatus(Request $request, $id)
    {
        $this->requireAdmin($request);
        $request->validate(['status' => 'required|in:pending,approved,rejected']);
        $review = Review::find($id);
        if (!$review) return response()->json(['message' => 'Отзыв не найден.'], 404);
        $oldStatus = $review->status;
        $review->update(['status' => $request->status]);
        if ($oldStatus !== $request->status) {
            $product = Product::find($review->product_id);
            $product?->recalculateRating();
        }
        
        // Invalidate cache
        CacheService::invalidateAll();
        
        return response()->json(['message' => 'Статус обновлён.']);
    }

    public function destroyReview(Request $request, $id)
    {
        $this->requireAdmin($request);
        $review = Review::find($id);
        if (!$review) return response()->json(['message' => 'Отзыв не найден.'], 404);
        $productId = $review->product_id;
        $wasApproved = $review->status === 'approved';
        $review->delete();
        if ($wasApproved) { $product = Product::find($productId); $product?->recalculateRating(); }
        
        // Invalidate cache
        CacheService::invalidateAll();
        
        return response()->json(['message' => 'Отзыв удалён.']);
    }

    // ---- News ----
    public function newsList(Request $request)
    {
        $this->requireAdmin($request);
        $news = News::with('author:id,login')->orderByDesc('id')->get()
            ->map(fn ($n) => [
                'id' => $n->id, 'title' => $n->title, 'slug' => $n->slug, 'body' => $n->body,
                'img' => $n->img,
                'is_published' => $n->is_published, 'published_at' => $n->published_at?->format('d.m.Y'),
                'author' => $n->author?->login ?? '—', 'created_at' => $n->created_at->format('d.m.Y'),
            ]);
        return response()->json($news);
    }

    public function storeNews(Request $request)
    {
        $admin = $this->requireAdmin($request);
        $request->validate([
            'title' => 'required|string|max:255', 'body' => 'required|string',
            'is_published' => 'nullable|in:0,1,true,false',
            'img_file' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ]);
        $isPublished = filter_var($request->input('is_published', false), FILTER_VALIDATE_BOOLEAN);
        $base = Str::slug($request->input('title'));
        $slug = $base; $counter = 1;
        while (News::where('slug', $slug)->exists()) $slug = $base . '-' . $counter++;
        try {
            $imgRef = $request->hasFile('img_file')
                ? ImageStorage::storeFromUpload($request->file('img_file'))
                : null;
        } catch (\Exception $e) {
            Log::error('[Admin] News image upload failed: ' . $e->getMessage());
            return response()->json(['message' => 'Ошибка при сохранении изображения: ' . $e->getMessage()], 500);
        }

        try {
            $news = PostgresSequenceService::runWithSequenceRetry(fn () => News::create([
                'title' => $request->input('title'),
                'slug' => $slug,
                'body' => $request->input('body'),
                'img' => $imgRef,
                'user_id' => $admin->id,
                'is_published' => PgBool::raw($isPublished),
                'published_at' => $isPublished ? now() : null,
            ]));
        } catch (\Exception $e) {
            Log::error('[Admin] News create failed: ' . $e->getMessage());
            return response()->json(['message' => 'Ошибка при создании новости: ' . $e->getMessage()], 500);
        }

        Log::info('[Admin] News created: id=' . $news->id . ' slug=' . $news->slug);
        
        // Invalidate cache
        CacheService::invalidateAll();
        
        return response()->json(['message' => 'Новость опубликована (id ' . $news->id . ').', 'news' => $news], 201);
    }

    public function updateNews(Request $request, $id)
    {
        $admin = $this->requireAdmin($request);
        $news = News::find($id);
        if (!$news) return response()->json(['message' => 'Новость не найдена.'], 404);

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'body' => 'sometimes|string',
            'is_published' => 'nullable|in:0,1,true,false',
            'img_file' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ]);

        $updates = [];

        if ($request->has('title') && $request->input('title') !== $news->title) {
            $updates['title'] = $request->input('title');
            $base = Str::slug($updates['title']);
            $slug = $base; $counter = 1;
            while (News::where('slug', $slug)->where('id', '!=', $id)->exists()) $slug = $base . '-' . $counter++;
            $updates['slug'] = $slug;
        }

        if ($request->has('body')) {
            $updates['body'] = $request->input('body');
        }

        if ($request->has('is_published')) {
            $isPublished = filter_var($request->input('is_published'), FILTER_VALIDATE_BOOLEAN);
            $updates['is_published'] = $isPublished;
            $updates['published_at'] = $isPublished ? now() : null;
        }

        if ($request->hasFile('img_file')) {
            try {
                $imgRef = ImageStorage::storeFromUpload($request->file('img_file'));
                $updates['img'] = $imgRef;
            } catch (\Exception $e) {
                Log::error('[Admin] News image update failed: ' . $e->getMessage());
                return response()->json(['message' => 'Ошибка при сохранении изображения: ' . $e->getMessage()], 500);
            }
        }

        if (!empty($updates)) {
            // Обновляем текстовые поля через модель, а is_published через DB::raw
            $toUpdateModel = [];
            $toUpdateRaw = [];
            foreach ($updates as $key => $value) {
                if ($key === 'is_published') {
                    $toUpdateRaw[$key] = $value;
                } else {
                    $toUpdateModel[$key] = $value;
                }
            }

            if (!empty($toUpdateModel)) {
                foreach ($toUpdateModel as $key => $value) {
                    $news->$key = $value;
                }
                $news->save();
            }

            if (!empty($toUpdateRaw)) {
                $rawUpdates = [];
                if (isset($toUpdateRaw['is_published'])) {
                    $rawUpdates[] = 'is_published = ' . ($toUpdateRaw['is_published'] ? 'true' : 'false');
                }
                if (isset($updates['published_at'])) {
                    $rawUpdates[] = 'published_at = ' . ($updates['published_at'] ? "'" . $updates['published_at']->format('Y-m-d H:i:s') . "'" : 'NULL');
                }
                if (!empty($rawUpdates)) {
                    DB::statement('UPDATE news SET ' . implode(', ', $rawUpdates) . ' WHERE id = ?', [$id]);
                }
            }
        }

        Log::info('[Admin] News updated: id=' . $news->id);

        CacheService::invalidateAll();

        return response()->json(['message' => 'Новость обновлена.', 'news' => $news->fresh()]);
    }

    public function toggleNews(Request $request, $id)
    {
        $this->requireAdmin($request);
        $news = News::find($id);
        if (!$news) return response()->json(['message' => 'Новость не найдена.'], 404);
        $newValue = !$news->is_published;
        // Прямой SQL запрос для обновления boolean поля (обходим касты Eloquent)
        DB::statement('UPDATE news SET is_published = ?, published_at = ? WHERE id = ?', [
            $newValue ? 'true' : 'false',
            $newValue ? now() : null,
            $id
        ]);
        $news->refresh();
        
        // Invalidate cache
        CacheService::invalidateAll();
        
        return response()->json(['message' => $newValue ? 'Новость опубликована.' : 'Новость снята с публикации.', 'is_published' => $newValue]);
    }

    public function destroyNews(Request $request, $id)
    {
        $this->requireAdmin($request);
        $news = News::find($id);
        if (!$news) return response()->json(['message' => 'Новость не найдена.'], 404);
        $news->delete();
        Log::info('[Admin] News deleted: id=' . $id);
        
        // Invalidate cache
        CacheService::invalidateAll();
        
        return response()->json(['message' => 'Новость удалена.']);
    }
}