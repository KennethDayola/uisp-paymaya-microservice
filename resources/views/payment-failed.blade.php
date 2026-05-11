<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/payment.css') }}">
    <style>
        :root {
            --status:        #e05252;
            --status-bg:     rgba(224, 82, 82, 0.1);
            --status-border: rgba(224, 82, 82, 0.25);
        }
    </style>
</head>
<body>

    <div class="topbar">
        <img src="{{ asset('images/uisp-logo.png') }}" alt="UISP" style="height: 24px; padding: 2px 6px;">
        <div class="topbar-divider"></div>
        <span class="topbar-section">Payment</span>
    </div>

    <div class="card">

        <div class="card-header">
            <div class="status-dot"></div>
            <span class="card-title">Payment Failed</span>
            <span class="card-invoice-id">Invoice #{{ $invoice->invoice_no ?? 'N/A' }}</span>
        </div>

        <div class="card-body">
            <div class="icon-wrap">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </div>
            <div class="status-title">Payment could not be processed</div>
            <div class="status-desc">
                Your payment for <span class="invoice-ref">Invoice #{{ $invoice->invoice_no ?? 'N/A' }}</span> failed. No charges have been made to your account.
            </div>
            <div class="status-hint">Please check your payment details and try again.</div>
        </div>

        <div class="card-footer">
            <a href="{{ $invoice ? route('checkout', ['invoiceNo' => $invoice->invoice_no]) : '#' }}" class="btn-primary">
                <svg viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-3.54"/></svg>
                Try Again
            </a>
            <a href="https://uisp.exis-inc.com/crm/login" class="btn-secondary">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Go to UISP
            </a>
        </div>

    </div>

</body>
</html>