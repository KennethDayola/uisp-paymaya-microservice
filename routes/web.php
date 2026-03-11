<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Test routes to preview payment page designs
Route::prefix('test')->group(function () {
    
    Route::get('/payment-already-paid', function () {
        // Mock data for already paid view
        $invoice = (object)[
            'invoice_no' => 'INV-2024-001',
        ];
        
        $payment = (object)[
            'total_amount' => 2500.00,
            'maya_checkout_id' => 'MAYA-123456789',
            'paid_at' => now()->subDays(2),
        ];
        
        return view('payment-already-paid', compact('invoice', 'payment'));
    });
    
    Route::get('/payment-overdue', function () {
        // Mock data for overdue view
        return view('payment-overdue', [
            'invoiceNo' => 'INV-2024-002',
            'dueDate' => now()->subDays(10)->format('Y-m-d'),
        ]);
    });
    
});
