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
        Schema::create('watchlist_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 160)->nullable();
            $table->string('sport_key', 80)->index();
            $table->string('league', 120)->nullable();
            $table->string('market', 50)->default('h2h');
            $table->string('team', 160)->nullable();
            $table->decimal('min_edge', 5, 3)->default(0.025);
            $table->boolean('notify')->default(true);
            $table->json('quiet_hours')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'sport_key', 'market', 'team'], 'watchlist_user_market_team_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('watchlist_entries');
    }
};


