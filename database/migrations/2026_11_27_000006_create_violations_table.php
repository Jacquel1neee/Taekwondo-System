<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->enum('side', ['red', 'blue']);
            $table->enum('type', ['warning', 'foul']);
            $table->string('recorded_by', 36);
            $table->timestamp('reverted_at')->nullable();
            $table->unsignedBigInteger('reverted_by')->nullable();
            $table->timestamps();

            $table->index(['match_id', 'side', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('violations');
    }
};
