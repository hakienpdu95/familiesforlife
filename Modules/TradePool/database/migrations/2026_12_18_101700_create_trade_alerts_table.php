<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_alerts', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('fingerprint', 120)->unique();
            $table->string('type', 30)->index();
            $table->string('severity', 10);
            $table->string('title', 255);
            $table->text('body')->nullable();
            $table->string('url', 500)->nullable();
            $table->json('payload')->nullable();
            $table->foreignId('ocop_subject_id')->nullable()->constrained('ocop_subjects')->cascadeOnDelete();
            $table->foreignId('deal_item_id')->nullable()->constrained('deal_items')->cascadeOnDelete();
            $table->dateTime('first_detected_at');
            $table->dateTime('last_detected_at');
            $table->dateTime('notified_at')->nullable();
            $table->dateTime('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_alerts');
    }
};
