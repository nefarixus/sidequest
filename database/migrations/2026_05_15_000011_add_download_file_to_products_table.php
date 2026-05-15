<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'download_file')) {
                $table->string('download_file', 64)->nullable()->after('img');
            }
            if (! Schema::hasColumn('products', 'download_name')) {
                $table->string('download_name', 255)->nullable()->after('download_file');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['download_file', 'download_name']);
        });
    }
};
