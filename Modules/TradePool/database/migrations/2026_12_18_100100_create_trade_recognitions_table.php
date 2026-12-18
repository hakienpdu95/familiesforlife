<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_recognitions', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('ocop_subject_id')->constrained('ocop_subjects')->restrictOnDelete();
            $table->foreignId('ocop_product_id')->nullable()->constrained('ocop_products')->nullOnDelete();
            $table->string('kind', 30);
            $table->string('level', 20);
            $table->string('decision_no', 100);
            $table->date('decision_date');
            $table->string('issuer', 255);
            $table->unsignedSmallInteger('recognition_year');
            $table->date('valid_until')->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ocop_subject_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_recognitions');
    }
};
