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
                'message' => 'Файл не загружен. Возможно, превышена граница PHP (' . $uploadMax . '). Обратитесь к администратору.',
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
     * Get full user profile including accessories, library, and orders.
     */
    public function fullProfile(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $this->migrateLegacyDataAvatar($user);

        // Load user with appended attributes
        $user->append('avatar_url');

        // Get user's library (products in user_products)
        $library = $user->products()->with(['categories', 'tags'])->get();

        // Get user's orders
        $orders = $user->orders()->with(['items.product'])->orderBy('created_at', 'desc')->get();

        // Get user's owned accessories
        $ownedAccessories = $user->accessories()
            ->withPivot('unlocked_at')
            ->orderByDesc('pivot_unlocked_at')
            ->get()
            ->map(function ($accessory) {
                return [
                    'id' => $accessory->id,
                    'name' => $accessory->name,
                    'type' => $accessory->type,
                    'image_url' => $accessory->image_url,
                    'price' => $accessory->price,
                    'is_rare' => $accessory->is_rare,
                    'is_featured' => $accessory->is_featured,
                    'unlocked_at' => $accessory->pivot->unlocked_at,
                ];
            });

        // Get user's equipped accessories
        $equippedAccessories = \App\Models\UserEquippedAccessory::where('user_id', $user->id)->get();
        
        // Format equipped accessories by type
        $equippedFrame = null;
        $equippedOverlay = null;
        $equippedIcon = null;
        $equippedTitle = null;
        
        foreach ($equippedAccessories as $equipped) {
            switch ($equipped->slot) {
                case 'frame':
                    $equippedFrame = $equipped->load('accessory');
                    break;
                case 'overlay':
                    $equippedOverlay = $equipped->load('accessory');
                    break;
                case 'icon':
                    $equippedIcon = $equipped->load('accessory');
                    break;
                case 'title':
                    $equippedTitle = $equipped->load('accessory');
                    break;
            }
        }

        return response()->json([
            'user' => $user,
            'library' => $library,
            'orders' => $orders->map(function ($order) {
                return [
                    'id' => $order->id,
                    'total' => $order->total,
                    'status' => $order->status,
                    'created_at' => $order->created_at->format('d.m.Y H:i'),
                    'items' => $order->items->map(function ($item) {
                        return [
                            'product_id' => $item->product_id,
                            'product_name' => $item->product->name ?? 'Неизвестный продукт',
                            'product_img' => $item->product->img ?? null,
                            'quantity' => $item->quantity,
                            'points_spent' => $item->points_spent,
                        ];
                    }),
                ];
            }),
            'owned_accessories' => $ownedAccessories,
            'equipped_frame' => $equippedFrame,
            'equipped_overlay' => $equippedOverlay,
            'equipped_icon' => $equippedIcon,
            'equipped_title' => $equippedTitle,
        ]);
    }

    /**
     * HTML-форма загрузки аватара для popup (обход Vercel лимита ~4.5 МБ).
     */
    public function avatarUploadPage()
    {
        return view('avatar-upload');
    }

    /**
     * Get full user profile data including accessories and orders.
     */
    public function profile(Request $request)
    {
        $user = $request->user();

        // Load user with related counts
        $user = $user->loadCount([
            'products as library_count',
            'reviews as reviews_count',
        ]);

        $this->migrateLegacyDataAvatar($user);

        $user->append('avatar_url');

        // Получаем аксессуары пользователя
        $ownedAccessories = $user->accessories()
            ->withPivot('unlocked_at')
            ->orderByDesc('pivot_unlocked_at')
            ->get()
            ->map(function ($accessory) {
                return [
                    'id' => $accessory->id,
                    'name' => $accessory->name,
                    'type' => $accessory->type,
                    'image_url' => $accessory->image_url,
                    'price' => $accessory->price,
                    'is_rare' => $accessory->is_rare,
                    'is_featured' => $accessory->is_featured,
                    'is_active' => $accessory->is_active,
                ];
            });

        // Получаем экипированные аксессуары
        $equippedAccessories = \App\Models\UserEquippedAccessory::getUserEquipped($user->id);

        // Получаем заказы пользователя
        $orders = \App\Models\Order::where('user_id', $user->id)
            ->with(['items' => function($query) {
                $query->with('product');
            }])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'status' => $order->status,
                    'total' => $order->total,
                    'created_at' => $order->created_at->format('d.m.Y H:i'),
                    'items' => $order->items->map(function ($item) {
                        return [
                            'product_id' => $item->product_id,
                            'product_name' => $item->product->name ?? 'Неизвестный продукт',
                            'product_img' => $item->product->img ?? null,
                            'quantity' => $item->quantity,
                            'points_spent' => $item->points_spent,
                        ];
                    }),
                ];
            });

        // Получаем библиотеку пользователя
        $library = $user->products()->get()->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'img' => $product->img,
                'created_at' => $product->created_at->format('d.m.Y'),
            ];
        });

        return response()->json([
            'user' => $user,
            'library' => $library,
            'orders' => $orders,
            'owned_accessories' => $ownedAccessories,
            'equipped_frame' => $equippedAccessories['frame'] ?? null,
            'equipped_overlay' => $equippedAccessories['overlay'] ?? null,
            'equipped_icon' => $equippedAccessories['icon'] ?? null,
            'equipped_title' => $equippedAccessories['title'] ?? null,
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
