<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Already Paid</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/payment.css') }}">
    <style>
        :root {
            --status:        #1aaa6b;
            --status-bg:     rgba(26, 170, 107, 0.1);
            --status-border: rgba(26, 170, 107, 0.25);
        }
    </style>
</head>
<body>

    <div class="topbar">
        <img src="{{ asset('images/uisp-logo.png') }}" alt="UISP" style="height: 24px; padding: 2px 6px;">
        <div class="topbar-divider"></div>
        <span class="topbar-section">Payment</span>
    </div>

<div class="card" style="margin-top: 8px;">
    
        <div class="card-header">
            <div class="status-dot"></div>
            <span class="card-title">Invoice Already Paid</span>
            <span class="card-invoice-id">Invoice #{{ $invoice->invoice_no ?? 'N/A' }}</span>
        </div>

        <div class="card-body">
            <div class="icon-wrap">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <div class="status-title">This invoice has been paid</div>
            <div class="status-desc">
                Payment for <span class="invoice-ref">Invoice #{{ $invoice->invoice_no ?? 'N/A' }}</span> has already been completed.
            </div>
            <div class="amount-block">
                <div class="amount-label">Amount Paid</div>
                <div class="amount-value"><span class="amount-currency">₱</span>{{ number_format($payment->total_amount ?? 0, 2) }}</div>
            </div>
        </div>

        <div class="section-label">Payment Details</div>
        <div class="details">
            <div class="detail-row">
                <span class="detail-key">Transaction ID</span>
                <span class="detail-val">{{ $payment->maya_checkout_id ?? 'N/A' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-key">Invoice ID</span>
                <span class="detail-val">#{{ $invoice->invoice_no ?? 'N/A' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-key">Payment Date</span>
                <span class="detail-val">{{ $payment->paid_at?->format('d M Y') ?? 'N/A' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-key">Status</span>
                <span class="detail-val">Paid</span>
            </div>
        </div>

        <div class="card-footer">
            <a href="{{ url('/payment') }}" class="btn-primary">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Go to UISP
            </a>
            <div class="footer-note">No further action required</div>
        </div>

    </div>

</body>
</html>
