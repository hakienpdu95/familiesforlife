<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('province_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('province_id')->constrained('provinces')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('badge', 120)->nullable();
            $table->string('name_vi', 255);
            $table->string('name_en', 255)->nullable();
            $table->string('theme_vi', 255)->nullable();
            $table->string('theme_en', 255)->nullable();
            $table->text('intro')->nullable();
            $table->string('logo', 255)->nullable();
            $table->unsignedInteger('logo_width')->nullable();
            $table->unsignedInteger('logo_height')->nullable();
            $table->json('palette')->nullable();
            $table->json('stats')->nullable();
            $table->json('milestones')->nullable();
            $table->string('legal_reference', 500)->nullable();
            $table->string('legal_url', 500)->nullable();
            $table->string('directing_agencies', 500)->nullable();
            $table->string('source_note', 500)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_spotlight')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['province_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('province_campaigns');
    }
};
