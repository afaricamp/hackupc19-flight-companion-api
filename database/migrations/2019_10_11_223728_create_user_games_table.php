<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('flight_id')->constrained();
            $table->double('score')->default(0);
            $table->double('multiplier')->default(0);
            $table->timestamps();

            // Serves the passenger ranking (by flight) and a player's best games (by flight and user).
            $table->index(['flight_id', 'user_id', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_games');
    }
};
