<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('payment_method', [
                'CARD',
                'MAYA_WALLET',
                'GCASH',
                'QRPH',
                'SHOPEEPAY',
            ])->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('payment_method', [
                'CARD',
                'MAYA_WALLET',
                'GCASH',
                'QRPH',
                'SHOPEEPAY',
            ])->default('MAYA_WALLET')->change();
        });
    }
};
