<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_categories', function (Blueprint $table) {
            $table->text('image_path')->nullable()->after('description');
            $table->text('video_url')->nullable()->after('image_path');
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->text('video_url')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('menu_categories', function (Blueprint $table) {
            $table->dropColumn(['image_path', 'video_url']);
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['video_url']);
        });
    }
};
