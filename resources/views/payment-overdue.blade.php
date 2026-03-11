<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Overdue</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/payment.css') }}">
    <style>
        :root {
            --status:        #f59e0b;
            --status-bg:     rgba(245, 158, 11, 0.1);
            --status-border: rgba(245, 158, 11, 0.25);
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
            <span class="card-title">Invoice Overdue</span>
            <span class="card-invoice-id">Invoice #{{ $invoiceNo ?? 'N/A' }}</span>
        </div>

        <div class="card-body">
            <div class="icon-wrap">
                <svg viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            </div>
            <div class="status-title">This invoice is overdue</div>
            <div class="status-desc">
                <span class="invoice-ref">Invoice #{{ $invoiceNo ?? 'N/A' }}</span> has passed its due date and can no longer be paid through this portal.
            </div>
            @if($dueDate)
            <div class="status-hint">Due date was {{ \Carbon\Carbon::parse($dueDate)->format('d M Y') }}</div>
            @endif
        </div>

        <div class="info-box">
            <div class="info-box-icon">ℹ</div>
            <div class="info-box-text">
                Please contact your service provider to discuss payment arrangements for overdue invoices.
            </div>
        </div>

        <div class="card-footer">
            <a href="{{ url('/payment') }}" class="btn-primary">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Go to UISP
            </a>
        </div>

    </div>

</body>
</html>
