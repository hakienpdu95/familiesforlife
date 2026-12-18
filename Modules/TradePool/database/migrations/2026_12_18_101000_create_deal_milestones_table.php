<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deal_milestones', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('deal_item_id')->constrained('deal_items')->cascadeOnDelete();
            $table->string('type', 20);
            $table->date('occurred_on');
            $table->unsignedSmallInteger('order_seq')->nullable();
            $table->decimal('ordered_qty', 14, 2)->nullable();
            $table->decimal('delivered_qty', 14, 2)->nullable();
            $table->decimal('rejected_qty', 14, 2)->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('delivery_status', 20)->nullable();
            $table->string('payment_status', 20)->nullable();
            $table->decimal('paid_amount', 14, 2)->nullable();
            $table->string('trust_level', 20)->default('admin_entered')->index();
            $table->text('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['deal_item_id', 'type', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deal_milestones');
    }
};
