<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('bank_account_number', 10)->nullable()->after('email');
            $table->string('bank_code', 10)->nullable()->after('bank_account_number');
            $table->string('paystack_recipient_code')->nullable()->after('bank_code');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bank_account_number', 'bank_code', 'paystack_recipient_code']);
        });
    }
};
