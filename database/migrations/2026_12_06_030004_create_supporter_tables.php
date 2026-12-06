<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supporter_boards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('tournament_id');
        });

        Schema::create('supporter_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supporter_board_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('school_name')->default('');
            $table->unsignedInteger('attendance')->default(0);
            $table->unsignedInteger('chants')->default(0);
            $table->unsignedInteger('choreography')->default(0);
            $table->unsignedInteger('outfit')->default(0);
            $table->unsignedInteger('mascot')->default(0);
            $table->unsignedInteger('sportsmanship')->default(0);
            $table->unsignedInteger('teachers')->default(0);
            $table->unsignedInteger('total_score')->default(0);
            $table->timestamps();

            $table->index(['supporter_board_id', 'total_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supporter_scores');
        Schema::dropIfExists('supporter_boards');
    }
};
