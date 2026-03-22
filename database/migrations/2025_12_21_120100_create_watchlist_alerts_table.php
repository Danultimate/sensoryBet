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
        Schema::create('watchlist_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('watchlist_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('odds_snapshot_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('edge', 6, 4)->nullable();
            $table->string('message', 255);
            $table->json('payload')->nullable();
            $table->timestamp('triggered_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'triggered_at']);
            $table->index(['watchlist_entry_id', 'triggered_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('watchlist_alerts');
    }
};


