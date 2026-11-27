<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('winner_competitor_id')->nullable()->constrained('competitors');
            $table->enum('method', [
                'decision',
                'overtime_1',
                'overtime_2',
                'golden_kick',
                'disqualification',
                'chef_override',
                'walkover',
            ]);
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('reverted_at')->nullable();
            $table->unsignedBigInteger('reverted_by')->nullable();
            $table->timestamps();

            $table->index(['match_id', 'reverted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_results');
    }
};
