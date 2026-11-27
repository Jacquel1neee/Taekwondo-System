<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('judge_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ring_id')->constrained()->cascadeOnDelete();
            $table->string('judge_id', 36);
            $table->string('name', 50);
            $table->string('status', 12)->default('pending');
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['ring_id', 'judge_id']);
            $table->index(['ring_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('judge_registrations');
    }
};
