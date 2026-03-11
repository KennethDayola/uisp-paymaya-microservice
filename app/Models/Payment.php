<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = [
        'payment_method',
        'payment_status',
        'total_amount',
        'paid_at',
        'maya_checkout_id',
        'is_synced_to_uisp',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'paid_at'      => 'datetime',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function markAsPaid(): void
    {
        $updated = Payment::where('id', $this->id)
            ->where('payment_status', '!=', 'PAYMENT_SUCCESS')
            ->update([
                'payment_status' => 'PAYMENT_SUCCESS',
                'paid_at'        => now(),
            ]);

        if ($updated) {
            $this->refresh();
        }
    }

    public function markAsFailed(): void
    {
        $this->update(['payment_status' => 'PAYMENT_FAILED']);
    }

    public function markAsExpired(): void
    {
        $this->update(['payment_status' => 'PAYMENT_EXPIRED']);
    }

    public function isSuccessful(): bool
    {
        return $this->payment_status === 'PAYMENT_SUCCESS';
    }

    public function isPending(): bool
    {
        return $this->payment_status === 'PENDING_PAYMENT';
    }
}