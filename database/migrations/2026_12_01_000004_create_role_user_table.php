<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            // The foreign key to tournaments is added when that table is created (Phase 2).
            $table->unsignedBigInteger('tournament_id')->nullable()->index();
            $table->timestamps();

            $table->unique(['user_id', 'role_id', 'tournament_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
    }
};
