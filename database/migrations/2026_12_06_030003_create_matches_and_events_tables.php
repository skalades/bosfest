<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('match_number');
            $table->string('phase', 30);

            // Bracket slot lineage (slot | winner | loser)
            $table->string('home_source_type', 15);
            $table->unsignedSmallInteger('home_source_ref');
            $table->string('away_source_type', 15);
            $table->unsignedSmallInteger('away_source_ref');

            $table->foreignId('home_team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->foreignId('away_team_id')->nullable()->constrained('teams')->nullOnDelete();

            // Schedule
            $table->date('scheduled_date')->nullable();
            $table->string('start_time', 5)->nullable(); // HH:MM
            $table->string('end_time', 5)->nullable();   // HH:MM
            $table->string('venue')->nullable();
            $table->string('timezone', 40)->default('Asia/Jakarta');

            // Score & live state
            $table->unsignedSmallInteger('home_score')->default(0);
            $table->unsignedSmallInteger('away_score')->default(0);
            $table->unsignedSmallInteger('pen_home')->default(0);
            $table->unsignedSmallInteger('pen_away')->default(0);
            $table->string('status', 25)->default('unscheduled');
            $table->string('stage', 25)->default('not_started');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('timer_resumed_at')->nullable();
            $table->unsignedInteger('elapsed_seconds')->default(0);

            // DSP & Official approval
            $table->text('dsp_note')->nullable();
            $table->timestamp('dsp_locked_at')->nullable();
            $table->boolean('is_approved')->default(false);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('is_locked')->default(false);

            // Winner resolution & publication
            $table->foreignId('winner_team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->string('winner_decision', 20)->nullable(); // home | away | postponed | none
            $table->string('winner_source', 40)->nullable();   // Skor Otomatis | Manual Operator | Override Admin
            $table->timestamp('winner_updated_at')->nullable();
            $table->boolean('public_schedule')->default(false);
            $table->boolean('public_result')->default(false);

            $table->timestamps();

            $table->unique(['tournament_id', 'match_number']);
            $table->index(['tournament_id', 'scheduled_date', 'venue']);
            $table->index(['tournament_id', 'status']);
        });

        Schema::create('match_operators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['match_id', 'user_id']);
        });

        Schema::create('match_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->string('side', 10); // home | away
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->string('event_type', 25);
            $table->foreignId('player_id')->nullable()->constrained('team_players')->nullOnDelete();
            $table->string('player_name')->nullable();
            $table->foreignId('secondary_player_id')->nullable()->constrained('team_players')->nullOnDelete();
            $table->string('secondary_player_name')->nullable();
            $table->unsignedSmallInteger('minute')->default(0);
            $table->text('extra_note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['match_id', 'event_type']);
            $table->index(['player_id', 'event_type']);
        });

        Schema::create('match_winner_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('source', 40);
            $table->string('decision_label');
            $table->text('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_winner_histories');
        Schema::dropIfExists('match_events');
        Schema::dropIfExists('match_operators');
        Schema::dropIfExists('matches');
    }
};
