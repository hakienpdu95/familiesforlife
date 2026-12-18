<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supply_headrooms', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('ocop_product_id')->constrained('ocop_products')->restrictOnDelete();
            $table->foreignId('ocop_subject_id')->constrained('ocop_subjects')->restrictOnDelete();
            $table->string('availability', 20);
            $table->decimal('available_qty', 12, 2)->nullable();
            $table->decimal('committed_qty', 12, 2)->nullable();
            $table->string('unit', 20);
            $table->date('valid_until')->nullable();
            $table->string('data_quality', 20);
            $table->string('source', 20);
            $table->foreignId('access_link_id')->nullable()->constrained('trade_access_links')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ocop_product_id', 'created_at']);
            $table->index(['ocop_subject_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supply_headrooms');
    }
};
