<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_supplier_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('ocop_subject_id')->unique()->constrained('ocop_subjects')->restrictOnDelete();
            $table->string('eligibility', 20)->default('pending')->index();
            $table->boolean('can_issue_einvoice')->default(false);
            $table->string('food_safety_cert_no', 100)->nullable();
            $table->date('food_safety_cert_expiry')->nullable();
            $table->string('contact_name', 150);
            $table->string('contact_phone', 20);
            $table->string('contact_email', 150)->nullable();
            $table->unsignedSmallInteger('reminder_cycle_days')->default(30);
            $table->timestamp('last_reminded_at')->nullable();
            $table->decimal('reliability_score', 4, 2)->nullable();
            $table->string('eligibility_override_reason', 500)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_supplier_profiles');
    }
};
