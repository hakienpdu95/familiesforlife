<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_product_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('ocop_product_id')->unique()->constrained('ocop_products')->restrictOnDelete();
            $table->foreignId('ocop_subject_id')->constrained('ocop_subjects')->restrictOnDelete();
            $table->boolean('is_listed')->default(false);
            $table->string('pack_spec', 150)->nullable();
            $table->string('unit', 20);
            $table->decimal('moq', 12, 2)->nullable();
            $table->decimal('monthly_capacity', 12, 2)->nullable();
            $table->unsignedSmallInteger('shelf_life_days')->nullable();
            $table->json('season_months')->nullable();
            $table->unsignedSmallInteger('lead_time_days')->nullable();
            $table->string('storage_class', 20)->default('ambient');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ocop_subject_id', 'is_listed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_product_profiles');
    }
};
