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
            $table->string('subscription_plan', 16)->default('free')->after('preferred_sports');
            $table->string('subscription_interval', 16)->nullable()->after('subscription_plan');
            $table->string('subscription_status', 32)->default('inactive')->after('subscription_interval');
            $table->string('stripe_customer_id')->nullable()->after('subscription_status');
            $table->string('stripe_subscription_id')->nullable()->after('stripe_customer_id');
            $table->timestamp('current_period_end')->nullable()->after('stripe_subscription_id');

            $table->index('subscription_plan');
            $table->index('subscription_status');
            $table->index('stripe_customer_id');
            $table->index('stripe_subscription_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_subscription_plan_index');
            $table->dropIndex('users_subscription_status_index');
            $table->dropIndex('users_stripe_customer_id_index');
            $table->dropIndex('users_stripe_subscription_id_index');

            $table->dropColumn([
                'subscription_plan',
                'subscription_interval',
                'subscription_status',
                'stripe_customer_id',
                'stripe_subscription_id',
                'current_period_end',
            ]);
        });
    }
};

