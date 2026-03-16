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
       Schema::create('payment_webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('event_type');
            $table->string('checkout_id')->nullable()->index();
            $table->string('reference_number')->nullable()->index();
            $table->json('payload');
            $table->json('headers')->nullable();
            $table->enum('status', ['RECEIVED', 'PROCESSED', 'FAILED', 'IGNORED'])->default('RECEIVED');
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            // Added — speeds up dedup check
            $table->index(['checkout_id', 'event_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_webhooks');
    }
};
