<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ReviewController extends Controller
{
    public function index($productId)
    {
        $product = Product::find($productId);
        if (!$product) {
            return response()->json(['message' => 'Продукт не найден.'], 404);
        }

        $reviews = Review::where('product_id', $productId)
            ->where('status', 'approved')
            ->with('user:id,login')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($r) => [
                'id'         => $r->id,
                'rating'     => $r->rating,
                'body'       => $r->body,
                'created_at' => $r->created_at->format('d.m.Y'),
                'user_login' => $r->user?->login ?? 'Аноним',
            ]);

        return response()->json($reviews);
    }

    public function store(Request $request, $productId)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Необходима авторизация.'], 401);
        }

        $product = Product::find($productId);
        if (!$product) {
            return response()->json(['message' => 'Продукт не найден.'], 404);
        }

        $ownsProduct = $user->products()->where('product_id', $productId)->exists();
        if (!$ownsProduct) {
            return response()->json(['message' => 'Вы можете оставить отзыв только на приобретённый товар.'], 403);
        }

        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'body'   => 'required|string|min:5|max:2000',
        ], [
            'rating.required' => 'Укажите оценку.',
            'rating.min'      => 'Минимальная оценка — 1.',
            'rating.max'      => 'Максимальная оценка — 5.',
            'body.required'   => 'Напишите текст отзыва.',
            'body.min'        => 'Отзыв слишком короткий (минимум 5 символов).',
            'body.max'        => 'Отзыв слишком длинный (максимум 2000 символов).',
        ]);

        $existing = Review::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $oldStatus = $existing->status;
            $existing->update([
                'rating' => $data['rating'],
                'body'   => $data['body'],
                'status' => 'pending',
            ]);
            // Если отзыв был approved — пересчитать, т.к. он теперь pending
            if ($oldStatus === 'approved') {
                $product->recalculateRating();
            }
            return response()->json(['message' => 'Отзыв обновлён и отправлен на модерацию.', 'review' => $existing]);
        }

        $review = Review::create([
            'user_id'    => $user->id,
            'product_id' => $productId,
            'rating'     => $data['rating'],
            'body'       => $data['body'],
            'status'     => 'pending',
        ]);

        Log::info('[Review] Created review id=' . $review->id . ' by user ' . $user->id);
        return response()->json(['message' => 'Отзыв отправлен на модерацию.', 'review' => $review], 201);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $review = Review::find($id);

        if (!$review) {
            return response()->json(['message' => 'Отзыв не найден.'], 404);
        }

        if ($review->user_id !== $user->id && $user->role !== 'admin') {
            return response()->json(['message' => 'Нет прав.'], 403);
        }

        $productId = $review->product_id;
        $wasApproved = $review->status === 'approved';
        $review->delete();

        // Пересчитать рейтинг если удалённый отзыв влиял на него
        if ($wasApproved) {
            $product = Product::find($productId);
            $product?->recalculateRating();
        }

        return response()->json(['message' => 'Отзыв удалён.']);
    }
}
