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

        // Explicitly append avatar_url to ensure it's included in the response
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
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Update user avatar.
     */
    public function updateAvatar(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ]);

        $file = $request->file('avatar');

        // Generate a unique filename (user_id_timestamp.ext)
        $extension = $file->getClientOriginalExtension();
        $filename = 'avatar_' . $user->id . '_' . time() . '.' . $extension;

        // Store the file in the public storage
        $path = $file->storeAs('public/avatars', $filename);

        // Store only the filename in the database
        $user->update(['avatar' => $filename]);

        // Generate the URL for the avatar
        $avatarUrl = '/storage/avatars/' . $filename;

        return response()->json([
            'message' => 'Аватар обновлён.',
            'avatar_url' => $avatarUrl,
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
                            'price_at_purchase' => $item->price_at_purchase,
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
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Logged out successfully.']);
    }
}