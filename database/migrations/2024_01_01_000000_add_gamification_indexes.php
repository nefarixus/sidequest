<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_products', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('favorites', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('user_daily_quests', function (Blueprint $table) {
            $table->index(['user_id', 'daily_quest_id', 'quest_date']);
        });

        Schema::table('user_achievements', function (Blueprint $table) {
            $table->index(['user_id', 'achievement_id']);
        });
    }

    public function down(): void
    {
        Schema::table('user_products', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('favorites', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('user_daily_quests', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'daily_quest_id', 'quest_date']);
        });

        Schema::table('user_achievements', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'achievement_id']);
        });
    }
};