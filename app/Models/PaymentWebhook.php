<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentWebhook extends Model
{
    protected $fillable = [
        'event_type',
        'checkout_id',
        'reference_number',
        'payload',
        'headers',
        'status',
        'error_message',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'headers' => 'array',
        'processed_at' => 'datetime',
    ];

    /**
     * Mark webhook as processed
     */
    public function markAsProcessed(): void
    {
        $this->update([
            'status' => 'PROCESSED',
            'processed_at' => now(),
        ]);
    }

    /**
     * Mark webhook as failed
     */
    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => 'FAILED',
            'error_message' => $errorMessage,
            'processed_at' => now(),
        ]);
    }

    /**
     * Mark webhook as ignored
     */
    public function markAsIgnored(string $reason): void
    {
        $this->update([
            'status' => 'IGNORED',
            'error_message' => $reason,
            'processed_at' => now(),
        ]);
    }
}
