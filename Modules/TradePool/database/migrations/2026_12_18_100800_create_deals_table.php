<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('code', 20)->unique();
            $table->foreignId('buyer_profile_id')->constrained('buyer_profiles')->restrictOnDelete();
            $table->unsignedBigInteger('buyer_rfq_id')->nullable()->index();
            $table->unsignedBigInteger('trade_pool_id')->nullable()->index();
            $table->foreignId('trade_quote_id')->nullable()->constrained('trade_quotes')->nullOnDelete();
            $table->foreignId('campaign_activity_id')->nullable()->constrained('campaign_activities')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('success_fee_rate', 5, 2)->nullable();
            $table->string('status', 20)->default('proposed')->index();
            $table->date('mou_signed_on')->nullable();
            $table->string('closed_reason', 255)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
