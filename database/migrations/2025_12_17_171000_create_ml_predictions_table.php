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
        Schema::create('ml_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bet_id')->constrained()->cascadeOnDelete();
            $table->string('market', 80)->nullable()->index();
            $table->string('model_version', 50)->index();
            $table->decimal('predicted_win_prob', 8, 4)->nullable();
            $table->decimal('implied_prob', 8, 4)->nullable();
            $table->decimal('edge', 9, 4)->nullable();
            $table->timestamp('generated_at')->useCurrent();
            $table->json('features')->nullable();
            $table->timestamps();

            $table->unique(['bet_id', 'model_version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ml_predictions');
    }
};


