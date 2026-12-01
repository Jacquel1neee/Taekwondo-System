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
        Schema::table('athlete_entries', function (Blueprint $table) {
            $table->string('guardian_name')->nullable();
            $table->timestamp('guardian_consented_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('athlete_entries', function (Blueprint $table) {
            $table->dropColumn(['guardian_name', 'guardian_consented_at']);
        });
    }
};
