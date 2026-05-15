<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('image_blobs')) {
            return;
        }

        Schema::create('image_blobs', function (Blueprint $table) {
            $table->id();
            $table->string('mime_type', 64);
            $table->text('data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_blobs');
    }
};
