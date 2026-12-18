<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deal_items', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('deal_id')->constrained('deals')->cascadeOnDelete();
            $table->foreignId('ocop_subject_id')->constrained('ocop_subjects')->restrictOnDelete();
            $table->foreignId('ocop_product_id')->constrained('ocop_products')->restrictOnDelete();
            $table->json('snapshot');
            $table->decimal('agreed_unit_price', 14, 2)->nullable();
            $table->string('unit', 20);
            $table->string('stage', 20)->default('proposed')->index();
            $table->date('first_trial_order_on')->nullable();
            $table->foreignId('replaced_by_item_id')->nullable()->constrained('deal_items')->nullOnDelete();
            $table->string('dropped_reason', 30)->nullable();
            $table->string('dropped_note', 255)->nullable();
            $table->decimal('success_fee_rate', 5, 2)->nullable();
            $table->string('shipping_batch_code', 40)->nullable()->index();
            $table->text('delivery_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ocop_subject_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deal_items');
    }
};
