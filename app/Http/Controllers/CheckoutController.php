<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    /**
     * Spend points: create order, add to library.
     */
    public function checkout(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
        ]);

        $user = $request->user();
        $product = Product::find($request->product_id);

        if (!$product) {
            return response()->json(['message' => 'Товар не найден.'], 404);
        }

        if ($user->products()->where('product_id', $product->id)->exists()) {
            return response()->json(['message' => 'Товар уже в вашей библиотеке.'], 400);
        }

        $cost = max(0, (int) $product->price);

        if ((int) $user->points_balance < $cost) {
            return response()->json([
                'message' => 'Недостаточно баллов для получения этой игры.',
                'required_points' => $cost,
                'current_points' => (int) $user->points_balance,
            ], 400);
        }

        try {
            DB::beginTransaction();

            $now = now();

            $orderId = DB::table('orders')->insertGetId([
                'user_id'    => $user->id,
                'status'     => 'paid_points',
                'total'      => $cost,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('order_items')->insert([
                'order_id'          => $orderId,
                'product_id'        => $product->id,
                'price_at_purchase' => $cost,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            $user->decrement('points_balance', $cost);

            // Используем Eloquent-связь чтобы правильно заполнить created_at/updated_at
            $user->products()->attach($product->id, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::commit();

            // Уведомление пользователя о покупке
            Notification::notifyUser(
                $user->id,
                'Игра получена за баллы',
                "Вы получили «{$product->name}» за {$cost} баллов. Игра добавлена в библиотеку.",
                'success',
                ['product_id' => $product->id, 'order_id' => $orderId]
            );

            Log::info('[Checkout] User ' . $user->id . ' purchased product ' . $product->id . ' order #' . $orderId);

            return response()->json([
                'message' => 'Игра успешно получена! Баллы списаны, игра добавлена в библиотеку.',
                'points_spent' => $cost,
                'points_balance' => (int) $user->fresh()->points_balance,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('[Checkout] Error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
            return response()->json(['message' => 'Ошибка при обработке платежа: ' . $e->getMessage()], 500);
        }
    }
}
