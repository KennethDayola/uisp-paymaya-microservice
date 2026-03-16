<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_webhooks', function (Blueprint $table) {
            $table->string('void_reason')->nullable()->after('error_message');
            $table->boolean('requires_void')->default(false)->after('void_reason');
            $table->boolean('voided')->default(false)->after('requires_void');
        });
    }

    public function down(): void
    {
        Schema::table('payment_webhooks', function (Blueprint $table) {
            $table->dropColumn(['void_reason', 'requires_void', 'voided']);
        });
    }
};