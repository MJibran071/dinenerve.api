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
        Schema::create('tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name'); // T1, VIP-01
            $table->unsignedInteger('capacity')->default(2);
            $table->string('status')->default('available'); // available, occupied, reserved, cleaning, out_of_service
            $table->decimal('pos_x', 8, 2)->nullable(); // for visual map
            $table->decimal('pos_y', 8, 2)->nullable();
            $table->string('shape')->nullable(); // circle, rect, etc.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tables');
    }
};
