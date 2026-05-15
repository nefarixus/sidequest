<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('filters')) {
            return;
        }

        // Создаем таблицу для фильтров
        Schema::create('filters', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Создаем таблицу для связывания фильтров с продуктами
        Schema::create('product_filters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('filter_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->unique(['product_id', 'filter_id']);
        });

        // Добавляем индексы для производительности
        Schema::table('product_filters', function (Blueprint $table) {
            $table->index('product_id');
            $table->index('filter_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_filters');
        Schema::dropIfExists('filters');
    }
};