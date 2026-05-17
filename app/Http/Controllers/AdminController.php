<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Product;
use App\Models\User;
use App\Models\Review;
use App\Services\B2DownloadStorage;
use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        $products = $query->get()->map(function ($product) {
            $product->category_names = $product->categories->pluck('name')->toArray();
            unset($product->categories);
            return $product;
        });
        return response()->json($products);
    }

    /**
     * Presigned PUT для загрузки установщика в Backblaze B2 (S3-compatible API).
     */
    public function presignProductDownload(Request $request)
    {
        $this->requireAdmin($request);

        if (! B2DownloadStorage::isEnabled()) {
            return response()->json(['message' => 'Backblaze B2 не настроен (см. .env B2_*).'], 503);
        }

        $request->validate([
            'filename'     => 'required|string|max:255',
            'content_type' => 'nullable|string|max:127',
            'size_bytes'   => 'required|integer|min:1|max:524288000',
        ], [
            'size_bytes.max' => 'Максимальный размер файла — 500 МБ.',
        ]);

        $filename = $request->input('filename');
        $ext      = strtolower(pathinfo($filename, PATHINFO_EXTENSION) ?: '');
        if (! in_array($ext, ['exe', 'zip', 'rar', '7z'], true)) {
            return response()->json(['message' => 'Допустимые расширения: exe, zip, rar, 7z.'], 422);
        }

        $mime = $request->input('content_type');
        if (! $mime || $mime === 'application/octet-stream') {
            $mime = match ($ext) {
                'zip' => 'application/zip',
                'rar' => 'application/x-rar-compressed',
                '7z'  => 'application/x-7z-compressed',
                default => 'application/octet-stream',
            };
        }

        $base = preg_replace('/[^a-zA-Z0-9._-]+/', '_', basename($filename));
        $base = mb_substr($base ?: 'installer', 0, 180);
        $key  = B2DownloadStorage::KEY_PREFIX . Str::ulid() . '_' . $base;

        $signed = B2DownloadStorage::presignPut($key, $mime, 1200);

        return response()->json([
            'key'         => $key,
            'upload_url'  => $signed['url'],
            'headers'     => $signed['headers'],
            'expires_in' => 1200,
        ]);
    }

    /**
     * Загрузить установщик в Backblaze B2 через сервер (без CORS).
     */
    public function uploadInstallerToB2(Request $request)
    {
        $this->requireAdmin($request);

        if (! B2DownloadStorage::isEnabled()) {
            return response()->json(['message' => 'Backblaze B2 не настроен (см. .env B2_*).'], 503);
        }

        $request->validate([
            'file' => 'required|file|mimes:exe,zip,rar,7z|max:512000', // 500MB limit
        ]);

        $file = $request->file('file');
        
        // Проверяем размер файла (500 MB)
        $maxFileSize = 500 * 1024 * 1024;
        if ($file->getSize() > $maxFileSize) {
            return response()->json(['message' => 'Максимальный размер файла — 500 МБ.'], 422);
        }
        
        $originalName = $file->getClientOriginalName();
        
        // Sanitize filename for key
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
        $key = B2DownloadStorage::KEY_PREFIX . Str::ulid() . '_' . $safeName;

        // Determine MIME type
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'exe' => 'application/x-msdownload',
            'zip' => 'application/zip',
            'rar' => 'application/x-rar-compressed',
            '7z'  => 'application/x-7z-compressed',
            default => 'application/octet-stream',
        };

        $uploaded = B2DownloadStorage::upload(
            $key,
            $file->getPathname(),
            $mime
        );

        if (! $uploaded) {
            return response()->json(['message' => 'Ошибка загрузки в Backblaze B2.'], 500);
        }

        return response()->json([
            'key'   => $key,
            'name'  => $originalName,
            'size'  => $file->getSize(),
        ]);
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
            'download_file'    => 'nullable|file|mimes:exe,zip,rar,7z|max:512000', // Increased to 500MB
            'download_b2_key'  => 'nullable|string|max:384',
            'download_b2_size' => 'nullable|integer|min:1|max:524288000',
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
        ]);

        if ($request->hasFile('download_file') && $request->filled('download_b2_key')) {
            throw ValidationException::withMessages([
                'download_file' => ['Укажите либо файл установщика, либо загрузку через Backblaze B2.'],
            ]);
        }

        $downloadRef  = null;
        $downloadName = null;

        if ($request->hasFile('download_file')) {
            if (! B2DownloadStorage::isEnabled()) {
                throw ValidationException::withMessages([
                    'download_file' => ['Загрузка файлов временно недоступна (B2 не настроен).'],
                ]);
            }

            $file = $request->file('download_file');
            
            // Проверяем размер файла (500 MB)
            $maxFileSize = 500 * 1024 * 1024;
            if ($file->getSize() > $maxFileSize) {
                throw ValidationException::withMessages([
                    'download_file' => ['Максимальный размер файла — 500 МБ.'],
                ]);
            }

            $originalName = $file->getClientOriginalName();
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
            $key = B2DownloadStorage::KEY_PREFIX . Str::ulid() . '_' . $safeName;

            $ext = strtolower($file->getClientOriginalExtension());
            $mime = match ($ext) {
                'exe' => 'application/x-msdownload',
                'zip' => 'application/zip',
                'rar' => 'application/x-rar-compressed',
                '7z'  => 'application/x-7z-compressed',
                default => 'application/octet-stream',
            };

            $uploaded = B2DownloadStorage::upload(
                $key,
                $file->getPathname(),
                $mime
            );

            if (! $uploaded) {
                throw ValidationException::withMessages([
                    'download_file' => ['Ошибка загрузки в Backblaze B2.'],
                ]);
            }

            $downloadRef  = 'b2:' . $key;
            $downloadName = $originalName;
        } elseif ($request->filled('download_b2_key')) {
            if (! B2DownloadStorage::isEnabled()) {
                throw ValidationException::withMessages([
                    'download_b2_key' => ['B2 не настроен на сервере.'],
                ]);
            }
            $key = $request->input('download_b2_key');
            if (! B2DownloadStorage::isValidKey($key)) {
                throw ValidationException::withMessages([
                    'download_b2_key' => ['Некорректный ключ объекта B2.'],
                ]);
            }
            $head = B2DownloadStorage::head($key);
            if (! $head) {
                throw ValidationException::withMessages([
                    'download_b2_key' => ['Файл в B2 не найден. Сначала загрузите установщик по выданной ссылке.'],
                ]);
            }
            $expected = (int) $request->input('download_b2_size', 0);
            if ($expected > 0 && abs($head['ContentLength'] - $expected) > 8) {
                throw ValidationException::withMessages([
                    'download_b2_size' => ['Размер файла в B2 не совпадает с объявленным.'],
                ]);
            }
            $downloadRef  = 'b2:' . $key;
            // Prefer provided download_name, otherwise extract from key or original upload metadata if available
            $downloadName = $request->input('download_name') ?: basename(str_replace('\\', '/', $key));
        }

        $product = Product::create([
            'name'          => $request->input('name'),
            'description'   => $request->input('description') ?: null,
            'price'         => max(0, (int) $request->input('price')),
            'img'           => ImageStorage::storeFromUpload($request->file('img_file')),
            'download_file' => $downloadRef,
            'download_name' => $downloadName,
            'rating'        => 0.00,
        ]);

        // Attach category if specified
        if ($request->filled('category_id')) {
            $product->categories()->sync([$request->input('category_id')]);
        }

        // Attach tags if specified
        if ($request->filled('tag_ids')) {
            $product->tags()->sync($request->input('tag_ids'));
        }

        Log::info('[Admin] Product created: id=' . $product->id . ' name=' . $product->name);

        return response()->json([
            'message' => 'Товар добавлен (id ' . $product->id . ').',
            'product' => $product,
        ], 201);
    }

    /**
     * Soft-delete a product.
     */
    public function destroyProduct(Request $request, $id)
    {
        $this->requireAdmin($request);

        $product = Product::withTrashed()->find($id);
        if (!$product) {
            return response()->json(['message' => 'Продукт не найден.'], 404);
        }

        $product->delete();
        Log::info('[Admin] Product soft-deleted: id=' . $id);

        return response()->json(['message' => 'Продукт удалён.']);
    }

    /**
     * Restore a soft-deleted product.
     */
    public function restoreProduct(Request $request, $id)
    {
        $this->requireAdmin($request);

        $product = Product::withTrashed()->find($id);
        if (!$product) {
            return response()->json(['message' => 'Продукт не найден.'], 404);
        }

        $product->restore();
        Log::info('[Admin] Product restored: id=' . $id);

        return response()->json(['message' => 'Продукт восстановлен.']);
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
        return response()->json(['message' => 'Роль обновлена.']);
    }

    public function destroyUser(Request $request, $id)
    {
        $admin = $this->requireAdmin($request);
        if ($admin->id == $id) return response()->json(['message' => 'Нельзя удалить себя.'], 400);

        $user = User::find($id);
        if (!$user) return response()->json(['message' => 'Пользователь не найден.'], 404);

        $user->delete();
        Log::info('[Admin] User deleted: id=' . $id);
        return response()->json(['message' => 'Пользователь удалён.']);
    }

    // ---- Reviews ----
    public function reviews(Request $request)
    {
        $this->requireAdmin($request);

        $query = Review::with('user:id,login', 'product:id,name')
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('body', 'like', '%' . $s . '%')
                  ->orWhereHas('user', fn ($u) => $u->where('login', 'like', '%' . $s . '%'))
                  ->orWhereHas('product', fn ($p) => $p->where('name', 'like', '%' . $s . '%'));
            });
        }
        if ($request->filled('rating')) {
            $query->where('rating', (int) $request->rating);
        }

        $reviews = $query->get()->map(fn ($r) => [
            'id'           => $r->id,
            'rating'       => $r->rating,
            'body'         => $r->body,
            'status'       => $r->status,
            'created_at'   => $r->created_at->format('d.m.Y'),
            'user_login'   => $r->user?->login ?? '—',
            'product_name' => $r->product?->name ?? '—',
            'product_id'   => $r->product_id,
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

        if ($wasApproved) {
            $product = Product::find($productId);
            $product?->recalculateRating();
        }

        return response()->json(['message' => 'Отзыв удалён.']);
    }

    // ---- News ----

    public function newsList(Request $request)
    {
        $this->requireAdmin($request);

        $news = News::with('author:id,login')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($n) => [
                'id'           => $n->id,
                'title'        => $n->title,
                'slug'         => $n->slug,
                'is_published' => $n->is_published,
                'published_at' => $n->published_at?->format('d.m.Y'),
                'author'       => $n->author?->login ?? '—',
                'created_at'   => $n->created_at->format('d.m.Y'),
            ]);

        return response()->json($news);
    }

    public function storeNews(Request $request)
    {
        $admin = $this->requireAdmin($request);

        $request->validate([
            'title'        => 'required|string|max:255',
            'body'         => 'required|string',
            'is_published' => 'nullable|in:0,1,true,false',
            'img_file'     => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ], [
            'title.required' => 'Укажите заголовок новости.',
            'body.required'  => 'Текст новости не может быть пустым.',
            'img_file.image' => 'Файл должен быть изображением.',
            'img_file.max'   => 'Максимальный размер файла — 5 МБ.',
        ]);

        $isPublished = filter_var($request->input('is_published', false), FILTER_VALIDATE_BOOLEAN);

        $base = Str::slug($request->input('title'));
        $slug = $base;
        $counter = 1;
        while (News::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter++;
        }

        $imgRef = null;
        if ($request->hasFile('img_file')) {
            $imgRef = ImageStorage::storeFromUpload($request->file('img_file'));
        }

        $news = News::create([
            'title'        => $request->input('title'),
            'slug'         => $slug,
            'body'         => $request->input('body'),
            'img'          => $imgRef,
            'user_id'      => $admin->id,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
        ]);

        Log::info('[Admin] News created: id=' . $news->id . ' slug=' . $news->slug);

        return response()->json(['message' => 'Новость опубликована (id ' . $news->id . ').', 'news' => $news], 201);
    }

    public function toggleNews(Request $request, $id)
    {
        $this->requireAdmin($request);

        $news = News::find($id);
        if (!$news) return response()->json(['message' => 'Новость не найдена.'], 404);

        $news->is_published = !$news->is_published;
        $news->published_at = $news->is_published ? now() : null;
        $news->save();

        $status = $news->is_published ? 'опубликована' : 'снята с публикации';
        return response()->json(['message' => "Новость {$status}.", 'is_published' => $news->is_published]);
    }

    public function destroyNews(Request $request, $id)
    {
        $this->requireAdmin($request);

        $news = News::find($id);
        if (!$news) return response()->json(['message' => 'Новость не найдена.'], 404);

        $news->delete();
        Log::info('[Admin] News deleted: id=' . $id);

        return response()->json(['message' => 'Новость удалена.']);
    }
}
