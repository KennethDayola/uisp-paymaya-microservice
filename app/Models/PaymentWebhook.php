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
        'payload'      => 'array',
        'headers'      => 'array',
        'processed_at' => 'datetime',
    ];

    public function markAsProcessed(): void
    {
        $this->update([
            'status'       => 'PROCESSED',
            'processed_at' => now(),
        ]);
    }

    public function markAsFailed(string $error): void
    {
        $this->update([
            'status'        => 'FAILED',
            'error_message' => $error,
            'processed_at'  => now(),
        ]);
    }

    public function markAsIgnored(string $reason): void
    {
        $this->update([
            'status'        => 'IGNORED',
            'error_message' => $reason,
            'processed_at'  => now(),
        ]);
    }
}