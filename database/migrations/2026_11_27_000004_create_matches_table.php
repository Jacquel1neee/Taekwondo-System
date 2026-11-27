<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ring_id')->constrained()->cascadeOnDelete();
            $table->foreignId('red_competitor_id')->constrained('competitors');
            $table->foreignId('blue_competitor_id')->nullable()->constrained('competitors');
            $table->enum('status', ['pending', 'running', 'paused', 'awaiting_overtime', 'finished'])
                ->default('pending');
            $table->enum('round_type', ['main', 'overtime_1', 'overtime_2', 'golden_kick'])
                ->default('main');
            $table->integer('sequence_no');
            $table->timestamps();

            $table->index(['ring_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};
