<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deal_followups', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('deal_item_id')->constrained('deal_items')->cascadeOnDelete();
            $table->string('checkpoint', 10);
            $table->date('due_on');
            $table->string('status', 20)->default('scheduled');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->boolean('reordered')->nullable();
            $table->string('blocker', 30)->nullable();
            $table->text('blocker_note')->nullable();
            $table->string('answered_by_party', 20)->nullable();
            $table->foreignId('answered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('access_link_id')->nullable()->constrained('trade_access_links')->nullOnDelete();
            $table->timestamps();

            $table->unique(['deal_item_id', 'checkpoint']);
            $table->index(['status', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deal_followups');
    }
};
