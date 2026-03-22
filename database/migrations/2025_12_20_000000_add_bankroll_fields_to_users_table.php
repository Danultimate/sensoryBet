<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('bankroll_amount', 14, 2)->nullable()->after('subscription_status');
            $table->decimal('flat_percent', 5, 2)->nullable()->after('bankroll_amount');
            $table->boolean('use_kelly')->default(false)->after('flat_percent');
            $table->decimal('kelly_fraction', 4, 3)->default(0.5)->after('use_kelly');
            $table->decimal('daily_loss_limit', 14, 2)->nullable()->after('kelly_fraction');
            $table->decimal('exposure_limit_pct', 5, 2)->default(15)->after('daily_loss_limit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'bankroll_amount',
                'flat_percent',
                'use_kelly',
                'kelly_fraction',
                'daily_loss_limit',
                'exposure_limit_pct',
            ]);
        });
    }
};

