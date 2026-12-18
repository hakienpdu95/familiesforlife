<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('organization_name', 255);
            $table->string('buyer_type', 30);
            $table->unsignedSmallInteger('outlet_count')->nullable();
            $table->string('contact_name', 150);
            $table->string('phone', 20);
            $table->string('email', 150)->nullable();
            $table->char('province_code', 2)->default('01');
            $table->string('address', 255)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->boolean('allow_public_reference')->default(false);
            $table->timestamp('public_reference_consented_at')->nullable();
            $table->foreignId('public_reference_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('public_reference_note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_profiles');
    }
};
