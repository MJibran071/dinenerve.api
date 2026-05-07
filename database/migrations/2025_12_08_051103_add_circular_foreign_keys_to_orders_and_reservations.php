<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add foreign key from orders to reservations
        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('reservation_id')->references('id')->on('reservations')->nullOnDelete();
        });

        // Add foreign key from reservations to orders
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreign('linked_order_id')->references('id')->on('orders')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop foreign key from orders to reservations
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['reservation_id']);
        });

        // Drop foreign key from reservations to orders
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeign(['linked_order_id']);
        });
    }
};
