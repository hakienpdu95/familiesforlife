<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trade_supplier_profiles', function (Blueprint $table) {
            $table->json('reliability_breakdown')->nullable()->after('reliability_score');
            $table->dateTime('reliability_computed_at')->nullable()->after('reliability_breakdown');
        });
    }

    public function down(): void
    {
        Schema::table('trade_supplier_profiles', function (Blueprint $table) {
            $table->dropColumn(['reliability_breakdown', 'reliability_computed_at']);
        });
    }
};
