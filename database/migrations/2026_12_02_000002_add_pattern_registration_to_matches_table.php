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
        Schema::table('matches', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('athlete_entry_id')->nullable()->constrained()->restrictOnDelete();
            $table->unique(['athlete_entry_id', 'round_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropUnique(['athlete_entry_id', 'round_number']);
            $table->dropConstrainedForeignId('athlete_entry_id');
            $table->dropConstrainedForeignId('category_id');
        });
    }
};
