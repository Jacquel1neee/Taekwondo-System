<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('athlete_entry_id')->constrained()->cascadeOnDelete();
            $table->decimal('registered_weight', 5, 1)->nullable();
            $table->decimal('official_weight', 5, 1);
            $table->foreignId('weighed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('category_approved')->default(false);
            $table->text('note')->nullable();
            $table->timestamp('weighed_at')->useCurrent();
            $table->timestamps();

            $table->index(['athlete_entry_id', 'weighed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weights');
    }
};
