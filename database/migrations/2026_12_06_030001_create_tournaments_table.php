<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('subtitle')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('theme_font')->default('DM Sans');
            $table->string('primary_color', 20)->default('#315de8');
            $table->unsignedTinyInteger('half_duration')->default(20);
            $table->unsignedTinyInteger('break_duration')->default(10);
            $table->unsignedTinyInteger('extra_duration')->default(5);
            $table->unsignedTinyInteger('penalty_kickers')->default(5);
            $table->unsignedTinyInteger('extra_kickers')->default(1);
            $table->unsignedTinyInteger('yellow_card_limit')->default(2);
            $table->unsignedTinyInteger('red_card_suspension')->default(1);
            $table->text('payment_account_info')->nullable();
            $table->boolean('show_photos')->default(true);
            $table->boolean('show_timer')->default(true);
            $table->text('accounts_note')->nullable();
            $table->timestamp('schedule_published_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tournaments');
    }
};
