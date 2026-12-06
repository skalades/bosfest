<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('slot_number');
            $table->unsignedSmallInteger('pool_number')->nullable();
            $table->string('name');
            $table->string('logo_path')->nullable();
            $table->timestamps();

            $table->unique(['tournament_id', 'slot_number']);
        });

        Schema::create('team_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('order_no');
            $table->string('full_name')->default('');
            $table->string('jersey_number', 10)->nullable();
            $table->boolean('is_starter')->default(false);
            $table->string('photo_path')->nullable();
            $table->timestamps();

            $table->unique(['team_id', 'order_no']);
        });

        Schema::create('team_officials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('order_no');
            $table->string('role', 30); // manager, head_coach, official
            $table->string('full_name')->default('');
            $table->timestamps();

            $table->unique(['team_id', 'order_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_officials');
        Schema::dropIfExists('team_players');
        Schema::dropIfExists('teams');
    }
};
