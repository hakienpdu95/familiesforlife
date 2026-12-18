<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trade_access_links', function (Blueprint $table) {
            $table->unsignedBigInteger('deal_milestone_id')->nullable()->after('deal_followup_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('trade_access_links', function (Blueprint $table) {
            $table->dropIndex(['deal_milestone_id']);
            $table->dropColumn('deal_milestone_id');
        });
    }
};
