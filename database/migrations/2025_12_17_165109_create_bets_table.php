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
        Schema::create('bets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 50)->index();
            $table->string('sport', 80)->nullable();
            $table->string('league', 120)->nullable();
            $table->string('event', 180)->nullable();
            $table->string('market', 120)->nullable();
            $table->string('selection', 180)->nullable();
            $table->string('bet_type', 80)->nullable();
            $table->decimal('stake', 12, 2)->default(0);
            $table->decimal('odds', 8, 3)->nullable();
            $table->enum('result', ['pending', 'won', 'lost', 'void', 'cashout'])->default('pending')->index();
            $table->decimal('profit', 12, 2)->nullable();
            $table->string('currency', 8)->default('USD');
            $table->timestamp('placed_at')->nullable()->index();
            $table->timestamp('settled_at')->nullable();
            $table->json('raw_meta')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bets');
    }
};
