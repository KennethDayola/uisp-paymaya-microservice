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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->enum('payment_method', 
            [
                'CARD',
                'MAYA_WALLET',
                'GCASH',
                'QRPH'
            ])->default('MAYA_WALLET');

            $table->enum('payment_status', [
                'UNPAID',
                'PENDING_PAYMENT',
                'PAYMENT_SUCCESS',
                'PAYMENT_FAILED',
                'PAYMENT_EXPIRED'
                ])->default('UNPAID');
            $table->decimal('total_amount', 10, 2);
            $table->timestamp('paid_at')->nullable();
            $table->string('maya_checkout_id')->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
