<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_access_links', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('purpose', 30);
            $table->string('party', 20);
            $table->foreignId('ocop_subject_id')->nullable()->constrained('ocop_subjects')->cascadeOnDelete();
            $table->unsignedBigInteger('buyer_profile_id')->nullable()->index();
            $table->unsignedBigInteger('deal_followup_id')->nullable()->index();
            $table->dateTime('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('first_opened_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->unsignedInteger('use_count')->default(0);
            $table->string('sent_via', 20);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['purpose', 'ocop_subject_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_access_links');
    }
};
