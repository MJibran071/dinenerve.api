<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->decimal('max_stock', 12, 3)->nullable()->after('reorder_level');
            $table->decimal('unit_cost', 12, 3)->nullable()->after('max_stock');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn(['max_stock', 'unit_cost']);
        });
    }
};
