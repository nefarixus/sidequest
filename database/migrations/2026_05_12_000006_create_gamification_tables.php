<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('daily_quests')) {
            return;
        }

        Schema::create('daily_quests', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->string('description');
            $table->string('metric');
            $table->unsignedInteger('target')->default(1);
            $table->unsignedInteger('reward_points')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_daily_quests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('daily_quest_id')->constrained()->onDelete('cascade');
            $table->date('quest_date');
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'daily_quest_id', 'quest_date'], 'udq_unique_day');
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->string('description');
            $table->string('metric');
            $table->unsignedInteger('target')->default(1);
            $table->unsignedInteger('reward_points')->default(0);
            $table->foreignId('reward_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('achievement_id')->constrained()->onDelete('cascade');
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'achievement_id']);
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
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('achievements');
        Schema::dropIfExists('user_daily_quests');
        Schema::dropIfExists('daily_quests');
    }
};
