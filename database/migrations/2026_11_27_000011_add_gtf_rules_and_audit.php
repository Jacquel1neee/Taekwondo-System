<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->string('rule_key', 40)->default('sparring_gtf')->after('round_type');
        });

        DB::table('matches')->where('status', 'awaiting_overtime')->update(['status' => 'awaiting_golden_kick']);

        Schema::create('pattern_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->string('judge_id', 36);
            $table->decimal('score', 3, 1);
            $table->timestamps();

            $table->unique(['match_id', 'judge_id']);
        });

        Schema::create('match_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ring_id')->constrained()->cascadeOnDelete();
            $table->foreignId('match_id')->nullable()->constrained('matches')->nullOnDelete();
            $table->string('actor_role', 12);
            $table->string('actor_id', 64)->nullable();
            $table->string('actor_name', 120)->nullable();
            $table->string('action', 40);
            $table->text('reason')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ring_id', 'created_at']);
            $table->index(['match_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_actions');
        Schema::dropIfExists('pattern_scores');

        Schema::table('matches', function (Blueprint $table) {
            $table->dropColumn('rule_key');
        });
    }
};
