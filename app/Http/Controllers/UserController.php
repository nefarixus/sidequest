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

        // Get user's equipped accessories using the same approach as in profile() method
        $equippedAccessories = UserEquippedAccessory::getUserEquipped($user->id);
        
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
            'equipped_frame' => $equippedAccessories['frame'] ?? null,
            'equipped_overlay' => $equippedAccessories['overlay'] ?? null,
            'equipped_icon' => $equippedAccessories['icon'] ?? null,
            'equipped_title' => $equippedAccessories['title'] ?? null,
        ]);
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
     * HTML-форма загрузки аватара для popup (обход Vercel лимита ~4.5 МБ).
     */
    public function avatarUploadPage()
    {
        echo '<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Загрузка аватара</title>
<style>
body{background:#111;color:#fff;font-family:sans-serif;margin:0;min-height:100vh;display:flex;justify-content:center;align-items:center}
.card{background:#1a1a2e;padding:30px;border-radius:16px;text-align:center;max-width:450px;width:90%}
h2{color:#a78bfa;margin-top:0}
.info{color:#9ca3af;font-size:13px;margin:12px 0}
input[type=file]{display:block;margin:16px auto;color:#ccc;font-size:14px;width:100%;box-sizing:border-box}
button{background:#7c3aed;color:#fff;border:none;padding:14px 40px;border-radius:30px;font-size:16px;font-weight:bold;cursor:pointer;width:100%}
button:hover{background:#6d28d9}
.loading{display:none;color:#fbbf24;margin-top:12px}.loading.active{display:block}
.error{color:#f87171;margin-top:12px}
.success{color:#4ade80;margin-top:12px}
</style>
</head>
<body>
<div class="card">
<h2>Загрузка аватара</h2>
<p class="info">Допустимые форматы: jpg, jpeg, png, webp, gif (до 5 МБ)</p>
<form id="upform" enctype="multipart/form-data">
<input type="file" name="avatar" accept="image/*" required>
<button type="submit">Загрузить</button>
<div class="loading" id="loading">Загрузка...</div>
<div class="error" id="err"></div>
<div class="success" id="ok"></div>
</form>
<script>
// Токен передаётся через window.name (сохраняется при навигации на Beget)
let token = window.name || "";
if (!token || token.length < 20) {
  document.getElementById("err").textContent = "Ошибка авторизации. Закройте окно и попробуйте снова.";
}
document.getElementById("upform").addEventListener("submit", async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  document.getElementById("loading").classList.add("active");
  document.getElementById("err").textContent = "";
  try {
    const res = await fetch("/api/user/avatar", {
      method: "POST",
      headers: { "Authorization": "Bearer " + token, "Accept": "application/json" },
      body: fd
    });
    const data = await res.json();
    if (res.ok) {
      document.getElementById("ok").textContent = "Аватар обновлён!";
      try { window.opener.postMessage({type:"avatar-uploaded", avatar_url: data.avatar_url}, "*"); } catch(e) {}
      setTimeout(() => window.close(), 1200);
    } else {
      document.getElementById("err").textContent = data.message || "Ошибка загрузки";
    }
  } catch(err) {
    document.getElementById("err").textContent = "Сетевая ошибка. Попробуйте ещё раз.";
  } finally {
    document.getElementById("loading").classList.remove("active");
  }
});
</script>
</div>
</body>
</html>';
        exit;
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

        // Get user's equipped accessories using the same approach as in profile() method
        $equippedAccessories = \App\Models\UserEquippedAccessory::getUserEquipped($user->id);
        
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
