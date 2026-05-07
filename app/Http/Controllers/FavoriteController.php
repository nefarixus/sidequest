<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Product;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $favorites = Favorite::where('user_id', $user->id)
            ->with('product:id,name,img,price,rating')
            ->get()
            ->pluck('product')
            ->filter()
            ->values();

        return response()->json($favorites);
    }

    public function ids(Request $request)
    {
        $user = $request->user();
        $ids = Favorite::where('user_id', $user->id)->pluck('product_id');
        return response()->json($ids);
    }

    public function toggle(Request $request)
    {
        $user = $request->user();
        $request->validate(['product_id' => 'required|integer|exists:products,id']);

        $productId = $request->product_id;
        $existing = Favorite::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json(['status' => 'removed', 'message' => 'Удалено из избранного.']);
        }

        Favorite::create(['user_id' => $user->id, 'product_id' => $productId]);
        return response()->json(['status' => 'added', 'message' => 'Добавлено в избранное.']);
    }
}
