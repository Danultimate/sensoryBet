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
        Schema::create('odds_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('sport_key', 80)->index();
            $table->string('sport_title', 120)->nullable();
            $table->string('event_id', 120)->index();
            $table->string('market', 50)->index();
            $table->string('bookmaker', 80)->nullable();
            $table->timestamp('commence_time')->nullable()->index();
            $table->timestamp('last_update')->nullable();
            $table->string('home_team', 160)->nullable();
            $table->string('away_team', 160)->nullable();
            $table->decimal('price_home', 8, 3)->nullable();
            $table->decimal('price_away', 8, 3)->nullable();
            $table->decimal('price_draw', 8, 3)->nullable();
            $table->decimal('implied_home', 8, 4)->nullable();
            $table->decimal('implied_away', 8, 4)->nullable();
            $table->decimal('implied_draw', 8, 4)->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'market', 'bookmaker']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('odds_snapshots');
    }
};


