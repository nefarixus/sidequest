<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    /**
     * Get the authenticated user's data.
     */
    public function show(Request $request)
    {
        $user = $request->user()->loadCount([
            'products as library_count',
            'reviews as reviews_count',
        ]);

        $user->append('avatar_url');

        return response()->json($user);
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

        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
        ], [
            'avatar.required' => 'Выберите изображение.',
            'avatar.image'    => 'Файл должен быть изображением.',
            'avatar.mimes'    => 'Допустимые форматы: jpg, jpeg, png, webp, gif.',
            'avatar.max'      => 'Максимальный размер аватара — 2 МБ.',
        ]);

        $file = $request->file('avatar');
        $mime = $file->getMimeType();
        $data = base64_encode(file_get_contents($file->getRealPath()));
        $base64 = 'data:' . $mime . ';base64,' . $data;

        $user->update(['avatar' => $base64]);

        Log::info('[User] Avatar updated: id=' . $user->id);

        return response()->json([
            'message'    => 'Аватар обновлён.',
            'avatar_url' => $base64,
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
     * Log out the authenticated user.
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user && $request->bearerToken()) {
            $user->currentAccessToken()?->delete();

            return response()->json(['message' => 'Logged out successfully.']);
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Logged out successfully.']);
    }
}
