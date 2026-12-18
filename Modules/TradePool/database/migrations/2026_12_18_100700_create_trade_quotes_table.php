<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_quotes', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('code', 20)->unique();
            $table->foreignId('buyer_profile_id')->constrained('buyer_profiles')->restrictOnDelete();
            $table->unsignedBigInteger('buyer_rfq_id')->nullable()->index();
            $table->unsignedBigInteger('trade_pool_id')->nullable()->index();
            $table->json('items');
            $table->date('valid_until');
            $table->decimal('total_amount', 14, 2);
            $table->text('terms')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_quotes');
    }
};
