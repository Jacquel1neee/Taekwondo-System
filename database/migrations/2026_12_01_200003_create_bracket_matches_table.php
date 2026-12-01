<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bracket_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bracket_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('round');
            $table->string('round_name', 30);
            $table->unsignedSmallInteger('position');
            $table->unsignedSmallInteger('match_number')->nullable();
            $table->foreignId('red_entry_id')->nullable()->constrained('athlete_entries')->nullOnDelete();
            $table->foreignId('blue_entry_id')->nullable()->constrained('athlete_entries')->nullOnDelete();
            $table->foreignId('winner_entry_id')->nullable()->constrained('athlete_entries')->nullOnDelete();
            $table->unsignedBigInteger('next_match_id')->nullable();
            $table->string('next_slot', 4)->nullable();
            $table->foreignId('ring_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->string('status', 12)->default('waiting');
            $table->timestamps();

            $table->unique(['bracket_id', 'round', 'position']);
            $table->index(['bracket_id', 'match_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bracket_matches');
    }
};
