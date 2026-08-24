<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            // "Track" this achievement belongs to (e.g. "purchases"). Adding a
            // new track later (e.g. "referrals") needs zero code changes --
            // just seed rows with a new group value.
            $table->string('group');
            $table->unsignedInteger('threshold');
            $table->unsignedInteger('sort_order');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievements');
    }
};
