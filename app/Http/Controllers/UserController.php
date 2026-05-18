<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Notification;
use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;

class UserController extends Controller
{
    /**
     * Legacy data: URIs cannot be displayed via <img> on Bearer-only API (browser sends no token).
     * Move once into image_blobs and point user.avatar at blob:id → public GET /api/images/{id}.
     */
    protected function migrateLegacyDataAvatar(User $user): void
    {
        $raw = $user->avatar ?? null;
        if (! is_string($raw) || ! str_starts_with($raw, 'data:')) {
            return;
        }

        $ref = ImageStorage::migrateDataUri($raw);
        if (! is_string($ref) || $ref === $raw || ! str_starts_with($ref, 'blob:')) {
            return;
        }

        $user->forceFill(['avatar' => $ref])->saveQuietly();
        $user->refresh();
    }

    /**
     * Get the authenticated user's data.
     */
    public function show(Request $request)
    {
        $user = $request->user()->loadCount([
            'products as library_count',
            'reviews as reviews_count',
        ]);

        $this->migrateLegacyDataAvatar($user);

        $user->append('avatar_url');

        return response()->json($user);
    }

    /**
     * Legacy base64 avatars — separate request so /api/user stays small.
     */
    public function avatar(Request $request)
    {
        $user = $request->user();
        $this->migrateLegacyDataAvatar($user);
        $raw = $user->avatar;

        if (!$raw) {
            abort(404);
        }

        if (str_starts_with($raw, 'blob:')) {
            $blob = ImageStorage::resolveBlob($raw);
            if (!$blob) {
                abort(404);
            }
            $binary = base64_decode($blob->data, true);
            if ($binary === false) {
                abort(404);
            }

            return response($binary, 200, [
                'Content-Type'  => $blob->mime_type,
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        if (!str_starts_with($raw, 'data:') || !preg_match('#^data:([^;]+);base64,(.+)$#s', $raw, $m)) {
            abort(404);
        }

        $binary = base64_decode($m[2], true);
        if ($binary === false) {
            abort(404);
        }

        return response($binary, 200, [
            'Content-Type'  => $m[1],
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Update user profile (bio, login, etc).
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'login' => 'sometimes|string|max:255|unique:users,login,' . $user->id,
            'bio' => 'nullable|string|max:1000',
        ]);

        $user->update($validated);

        Log::info('[User] Profile updated: id=' . $user->id);

        $this->migrateLegacyDataAvatar($user);

        return response()->json([
            'message' => 'Профиль обновлён.',
            'user' => $user->fresh()->append('avatar_url'),
        ]);
    }

    /**
     * Update user avatar — stores as base64 in DB (Vercel-compatible).
     */
    public function updateAvatar(Request $request)
    {
        $user = $request->user();

        // Проверяем PHP-лимиты до валидации
        $uploadMax = ini_get('upload_max_filesize');
        $postMax   = ini_get('post_max_size');
        $file = $request->file('avatar');

        if (!$file) {
            Log::warning('[Avatar] No file received. PHP limits: upload_max=' . $uploadMax . ' post_max=' . $postMax);
            return response()->json([
                'message' => 'Файл не загружен. Возможно, превышен лимит PHP (' . $uploadMax . '). Обратитесь к администратору.',
            ], 422);
        }

        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ], [
            'avatar.required' => 'Выберите изображение.',
            'avatar.image'    => 'Файл должен быть изображением.',
            'avatar.mimes'    => 'Допустимые форматы: jpg, jpeg, png, webp, gif.',
            'avatar.max'      => 'Максимальный размер аватара — 5 МБ.',
        ]);

        $ref = ImageStorage::storeFromUpload($file);
        $user->update(['avatar' => $ref]);
        $user->refresh();

        Log::info('[User] Avatar updated: id=' . $user->id);

        return response()->json([
            'message'    => 'Аватар обновлён.',
            'avatar_url' => $user->avatar_url,
        ]);
    }

    /**
     * Get user order history.
     */
    public function orders(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with(['items' => function ($q) {
                $q->with('product:id,name,img');
            }])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'status' => $order->status,
                    'total' => $order->total,
                    'items_count' => $order->items->count(),
                    'items' => $order->items->map(function ($item) {
                        return [
                            'product_id' => $item->product_id,
                            'product_name' => $item->product->name ?? '—',
                            'product_img' => $item->product->img ?? null,
                            'points_spent' => (int) $item->price_at_purchase,
                        ];
                    }),
                    'created_at' => $order->created_at->format('d.m.Y H:i'),
                ];
            });

        return response()->json($orders);
    }

    /**
     * Stateless logout: revoke Bearer token only (no session — avoids 500 on Beget).
     */
    public function logout(Request $request)
    {
        try {
            $plain = $request->bearerToken();
            if ($plain) {
                PersonalAccessToken::findToken($plain)?->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('Logout token revoke failed: '.$e->getMessage());
        }

        return response()->json(['message' => 'Logged out successfully.']);
    }
}
