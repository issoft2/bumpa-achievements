<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            // Badges are keyed off a user's TOTAL unlocked-achievement count
            // across all groups (confirmed by the brief's own worked example:
            // 5 unlocked + 3 more = 8 needed for "Advanced").
            $table->unsignedInteger('required_achievement_count');
            $table->unsignedInteger('sort_order');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badges');
    }
};
