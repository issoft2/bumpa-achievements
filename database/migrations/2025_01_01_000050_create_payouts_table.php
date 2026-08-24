<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_kobo');
            $table->string('provider')->default('paystack');
            $table->string('provider_reference')->nullable();
            $table->string('status')->default('pending'); // pending | success | failed
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            // The idempotency guard referenced throughout: a user can only
            // ever have one payout row per badge, no matter how many times
            // BadgeUnlocked is dispatched for it.
            $table->unique(['user_id', 'badge_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
