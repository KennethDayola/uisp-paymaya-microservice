<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_no',
        'uisp_customer_id',
        'payment_id',
        'status', // added — UNPAID, PAID, FAILED
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}