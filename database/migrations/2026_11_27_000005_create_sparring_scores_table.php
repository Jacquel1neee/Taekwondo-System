<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sparring_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->string('judge_id', 36);
            $table->enum('side', ['red', 'blue']);
            $table->integer('points')->default(1);
            $table->enum('round_type', ['main', 'overtime_1', 'overtime_2', 'golden_kick'])
                ->default('main');
            $table->timestamp('reverted_at')->nullable();
            $table->unsignedBigInteger('reverted_by')->nullable();
            $table->timestamps();

            $table->index(['match_id', 'judge_id', 'side']);
            $table->index(['match_id', 'round_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sparring_scores');
    }
};
