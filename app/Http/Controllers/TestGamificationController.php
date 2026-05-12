<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use App\Models\Review;
use App\Models\Favorite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TestGamificationController extends Controller
{
    /**
     * Test the complete gamification flow
     */
    public function testCompleteFlow(Request $request)
    {
        if (!app()->environment('local')) {
            return response()->json(['message' => 'Testing only available in local environment'], 403);
        }

        try {
            DB::beginTransaction();

            // Create test user
            $user = User::create([
                'login' => 'test_user_' . time(),
                'email' => 'test' . time() . '@example.com',
                'password' => bcrypt('password'),
                'points_balance' => 1000,
            ]);

            // Create test product
            $product = Product::create([
                'name' => 'Test Product',
                'img' => 'test.jpg',
                'description' => 'Test description',
                'price' => 100,
                'rating' => 0,
            ]);

            $gamification = new GamificationController();
            
            // Test 1: Check initial metrics
            $initialMetrics = $gamification->userMetrics($user);
            $this->assertEquals(0, $initialMetrics['library_count']);
            $this->assertEquals(0, $initialMetrics['orders_count']);
            $this->assertEquals(0, $initialMetrics['reviews_count']);
            $this->assertEquals(0, $initialMetrics['library_today']);
            $this->assertEquals(0, $initialMetrics['orders_today']);
            $this->assertEquals(0, $initialMetrics['reviews_today']);
            $this->assertEquals(0, $initialMetrics['favorites_today']);
            $this->assertEquals(0, $initialMetrics['points_spent_today']);

            // Test 2: Add product to library (simulate checkout)
            $user->products()->attach($product->id, [
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Test 3: Create order
            $order = Order::create([
                'user_id' => $user->id,
                'status' => 'paid_points',
                'total' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Test 4: Create order item
            DB::table('order_items')->insert([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'price_at_purchase' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Test 5: Update user points
            $user->decrement('points_balance', 100);

            // Test 6: Add to favorites
            Favorite::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Test 7: Create review
            Review::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'rating' => 5,
                'body' => 'Great product!',
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Test 8: Check updated metrics
            $updatedMetrics = $gamification->userMetrics($user);
            $this->assertEquals(1, $updatedMetrics['library_count']);
            $this->assertEquals(1, $updatedMetrics['orders_count']);
            $this->assertEquals(1, $updatedMetrics['reviews_count']);
            $this->assertEquals(1, $updatedMetrics['library_today']);
            $this->assertEquals(1, $updatedMetrics['orders_today']);
            $this->assertEquals(1, $updatedMetrics['reviews_today']);
            $this->assertEquals(1, $updatedMetrics['favorites_today']);
            $this->assertEquals(100, $updatedMetrics['points_spent_today']);

            // Test 9: Check daily quests
            $dailyQuests = $gamification->dailyQuests($request);
            $questsData = json_decode($dailyQuests->content(), true);
            
            $this->assertIsArray($questsData);
            $this->assertGreaterThan(0, count($questsData));

            // Test 10: Check achievements
            $achievements = $gamification->achievements($request);
            $achievementsData = json_decode($achievements->content(), true);
            
            $this->assertIsArray($achievementsData);
            $this->assertGreaterThan(0, count($achievementsData));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'All gamification tests passed successfully!',
                'initial_metrics' => $initialMetrics,
                'updated_metrics' => $updatedMetrics,
                'daily_quests_count' => count($questsData),
                'achievements_count' => count($achievementsData),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('[TestGamification] Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Test failed: ' . $e->getMessage(),
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], 500);
        }
    }

    /**
     * Simple assertion helper
     */
    private function assertEquals($expected, $actual, $message = ''): void
    {
        if ($expected !== $actual) {
            throw new \Exception($message ?: "Assertion failed: expected {$expected}, got {$actual}");
        }
    }

    /**
     * Assert is array
     */
    private function assertIsArray($value, $message = ''): void
    {
        if (!is_array($value)) {
            throw new \Exception($message ?: 'Assertion failed: expected array');
        }
    }

    /**
     * Assert greater than
     */
    private function assertGreaterThan($expected, $actual, $message = ''): void
    {
        if ($actual <= $expected) {
            throw new \Exception($message ?: "Assertion failed: expected > {$expected}, got {$actual}");
        }
    }
}