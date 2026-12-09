<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            // A flight number repeats every day: a flight is a number on a date.
            $table->string('number');
            $table->date('date');
            $table->string('departure')->nullable();
            $table->string('arrival')->nullable();
            $table->string('status')->nullable();
            // A game's score is multiplied by the flight multiplier, so it has decimals.
            $table->double('score')->default(0);
            $table->double('multiplier')->default(0);
            // Null when the flight data API does not know the flight.
            $table->foreignId('airport_id')->nullable()->constrained();
            // Last time the flight data API was asked, whatever the answer.
            $table->timestamp('info_checked_at')->nullable();
            $table->timestamps();

            $table->unique(['number', 'date']);
            $table->index(['airport_id', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flights');
    }
};
