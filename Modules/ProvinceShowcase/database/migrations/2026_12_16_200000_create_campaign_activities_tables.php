<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_activity_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('province_campaigns')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('campaign_activity_groups')->nullOnDelete();
            $table->foreignId('province_id')->nullable()->constrained('provinces')->nullOnDelete();
            $table->string('code', 30)->nullable();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->json('fields')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['campaign_id', 'parent_id', 'sort_order']);
        });

        Schema::create('campaign_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('province_campaigns')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('campaign_activity_groups')->nullOnDelete();
            $table->foreignId('organizer_province_id')->nullable()->constrained('provinces')->nullOnDelete();
            $table->string('organizer_name', 255)->nullable();
            $table->string('title', 500);
            $table->string('time_label', 160)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('date_precision', 10)->default('day');
            $table->boolean('is_lunar')->default(false);
            $table->string('venue_text', 500)->nullable();
            $table->foreignId('venue_province_id')->nullable()->constrained('provinces')->nullOnDelete();
            $table->string('venue_country', 120)->nullable();
            $table->string('format', 20)->nullable();
            $table->string('host_agency', 500)->nullable();
            $table->text('partner_agencies')->nullable();
            $table->string('status', 20)->default('planned');
            $table->json('tags')->nullable();
            $table->json('extra_fields')->nullable();
            $table->string('source_ref', 160)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['campaign_id', 'group_id']);
            $table->index(['organizer_province_id', 'campaign_id']);
            $table->index(['campaign_id', 'starts_on']);
            $table->index('status');
        });

        if (Schema::hasTable('events') && ! Schema::hasColumn('events', 'campaign_activity_id')) {
            Schema::table('events', function (Blueprint $table) {
                $table->foreignId('campaign_activity_id')->nullable()->constrained('campaign_activities')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'campaign_activity_id')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dropConstrainedForeignId('campaign_activity_id');
            });
        }

        Schema::dropIfExists('campaign_activities');
        Schema::dropIfExists('campaign_activity_groups');
    }
};
