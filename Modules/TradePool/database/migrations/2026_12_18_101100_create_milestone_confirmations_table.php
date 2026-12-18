<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milestone_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_milestone_id')->constrained('deal_milestones')->cascadeOnDelete();
            $table->string('party', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('access_link_id')->nullable()->constrained('trade_access_links')->nullOnDelete();
            $table->string('decision', 20);
            $table->decimal('confirmed_qty', 14, 2)->nullable();
            $table->decimal('confirmed_amount', 14, 2)->nullable();
            $table->unsignedTinyInteger('quality_rating')->nullable();
            $table->text('comment')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->unique(['deal_milestone_id', 'party']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milestone_confirmations');
    }
};
