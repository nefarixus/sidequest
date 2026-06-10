<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('image_blobs')) {
            return;
        }

        if (! Schema::hasColumn('image_blobs', 'path')) {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE image_blobs ADD COLUMN IF NOT EXISTS path varchar(512)');
                DB::statement('ALTER TABLE image_blobs ALTER COLUMN data DROP NOT NULL');
            } else {
                Schema::table('image_blobs', function ($table) {
                    $table->string('path', 512)->nullable()->after('mime_type');
                });
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('image_blobs') || ! Schema::hasColumn('image_blobs', 'path')) {
            return;
        }

        Schema::table('image_blobs', function ($table) {
            $table->dropColumn('path');
        });
    }
};
