<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('accessories')) {
            return;
        }

        Schema::create('accessories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', ['frame', 'title', 'avatar_overlay', 'icon']);
            $table->text('description')->nullable();
            $table->integer('price')->default(0);
            $table->string('image_url')->nullable();
            $table->boolean('is_rare')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('user_accessories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('accessory_id')->constrained()->onDelete('cascade');
            $table->timestamp('unlocked_at');
            $table->timestamps();

            $table->unique(['user_id', 'accessory_id']);
        });

        Schema::create('user_equipped_accessories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('slot', ['frame', 'title', 'overlay', 'icon']);
            $table->foreignId('accessory_id')->constrained('accessories');
            $table->timestamp('equipped_at');
            $table->timestamps();

            $table->unique(['user_id', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_equipped_accessories');
        Schema::dropIfExists('user_accessories');
        Schema::dropIfExists('accessories');
    }
};
