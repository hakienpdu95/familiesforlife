<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wholesale_price_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ocop_product_id')->constrained('ocop_products')->restrictOnDelete();
            $table->decimal('min_qty', 12, 2);
            $table->decimal('max_qty', 12, 2)->nullable();
            $table->decimal('unit_price', 14, 2);
            $table->string('price_basis', 20);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['ocop_product_id', 'effective_to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wholesale_price_tiers');
    }
};
