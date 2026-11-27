<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // enum -> string 以支持 ended / locked 等工作流状态，同时保留现有数据。
        Schema::table('matches', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
        });

        Schema::table('matches', function (Blueprint $table) {
            $table->unsignedBigInteger('timer_started_ms')->nullable()->after('sequence_no');
            $table->unsignedBigInteger('timer_elapsed_ms')->default(0)->after('timer_started_ms');
            $table->unsignedTinyInteger('round_number')->default(1)->after('timer_elapsed_ms');
            $table->timestamp('locked_at')->nullable()->after('round_number');
            $table->string('category_label', 120)->nullable()->after('locked_at');
        });

        DB::table('matches')->where('status', 'finished')->update([
            'status' => 'locked',
            'locked_at' => now(),
        ]);

        Schema::table('competitors', function (Blueprint $table) {
            $table->string('belt', 30)->nullable()->after('gender');
        });

        Schema::table('rings', function (Blueprint $table) {
            $table->foreignId('current_bout_id')
                ->nullable()
                ->after('chef_user_id')
                ->constrained('matches')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_bout_id');
        });

        Schema::table('competitors', function (Blueprint $table) {
            $table->dropColumn('belt');
        });

        Schema::table('matches', function (Blueprint $table) {
            $table->dropColumn(['timer_started_ms', 'timer_elapsed_ms', 'round_number', 'locked_at', 'category_label']);
        });
    }
};
