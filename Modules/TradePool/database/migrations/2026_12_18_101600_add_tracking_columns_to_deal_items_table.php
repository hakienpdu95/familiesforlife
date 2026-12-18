<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deal_items', function (Blueprint $table) {
            $table->string('peak_stage', 20)->default('proposed')->after('stage')->index();
            $table->dateTime('dropped_at')->nullable()->after('dropped_note');
            $table->boolean('dropped_while_available')->nullable()->after('dropped_at');
        });

        DB::table('deal_items')->whereNotIn('stage', ['dropped', 'replaced'])->update(['peak_stage' => DB::raw('stage')]);

        Schema::table('deal_milestones', function (Blueprint $table) {
            $table->index(['type', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::table('deal_milestones', function (Blueprint $table) {
            $table->dropIndex(['type', 'occurred_on']);
        });

        Schema::table('deal_items', function (Blueprint $table) {
            $table->dropIndex(['peak_stage']);
            $table->dropColumn(['peak_stage', 'dropped_at', 'dropped_while_available']);
        });
    }
};
