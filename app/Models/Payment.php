<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasUuids;

    protected $fillable = [
        'invoice_id',
        'paymaya_checkout_id',
        'paymaya_payment_id',
        'idempotency_key',
        'amount',
        'currency',
        'status',
        'payment_method',
        'receipt_number',
        'paid_at',
        'expired_at',
        'failure_reason',
        'paymaya_response',
        'metadata',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'paid_at'          => 'datetime',
        'expired_at'       => 'datetime',
        'paymaya_response' => 'array',
        'metadata'         => 'array',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function webhooks(): HasMany
    {
        return $this->hasMany(PaymentWebhook::class, 'payment_id');
    }

    public function markAsPaid(): void
    {
        if ($this->isSuccessful()) return; // guard against double-processing

        $this->update([
            'status'  => 'PAYMENT_SUCCESS',
            'paid_at' => now(),
        ]);
    }

    public function markAsFailed(string $reason = null): void
    {
        $this->update([
            'status'         => 'PAYMENT_FAILED',
            'failure_reason' => $reason,
        ]);
    }

    public function markAsExpired(): void
    {
        $this->update([
            'status'     => 'PAYMENT_EXPIRED',
            'expired_at' => now(),
        ]);
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'PAYMENT_SUCCESS';
    }

    public function isPending(): bool
    {
        return $this->status === 'PENDING';
    }
}