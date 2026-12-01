<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rings', function (Blueprint $table) {
            $table->foreignId('tournament_id')->nullable()->constrained()->nullOnDelete();
            $table->string('discipline', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('rings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tournament_id');
            $table->dropColumn('discipline');
        });
    }
};
