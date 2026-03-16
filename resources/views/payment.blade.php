<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Confirmation</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/payment.css') }}">
    <style>
        :root {
            --status:        #00a99d;
            --status-bg:     rgba(0, 169, 157, 0.06);
            --status-border: rgba(71, 110, 108, 0.2);
        }
        body { padding-top: 90px; }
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
            <div class="status-dot pulse"></div>
            <span class="card-title">Payment Confirmation</span>
            <span class="card-invoice-id">Invoice #{{ $invoice->number }}</span>
        </div>

        <div class="invoice-hero">
            <div class="hero-left">
                <div class="eyebrow">Bill To</div>
                <div class="customer-name">{{ $user->firstName }} {{ $user->lastName }}</div>
                <div class="customer-location">{{ $user->organizationName ?? 'N/A' }}</div>
            </div>
            <div class="hero-right">
                <div class="eyebrow" style="text-align:right;">Amount Due</div>
                <div class="hero-amount"><span class="hero-currency">₱</span>{{ number_format($invoice->amountToPay, 2) }}</div>
                <div class="due-badge">Due {{ $invoice->dueDate ? \Carbon\Carbon::parse($invoice->dueDate)->format('d M Y') : 'N/A' }}</div>
            </div>
        </div>

        <div class="section-label">Items</div>
        @foreach($invoice->items as $item)
        <div class="line-item">
            <div class="line-item-top">
                <div>
                    <div class="line-item-name">{{ $item['label'] ?? 'Item' }}</div>
                    <div class="line-item-period"></div>
                </div>
                <div class="line-item-total">₱{{ number_format($item['total'] ?? 0, 2) }}</div>
            </div>
            <div class="line-item-meta">
                <div class="line-meta-item">
                    <span class="line-meta-label">Unit Price</span>
                    <span class="line-meta-val">₱{{ number_format($item['price'] ?? 0, 2) }}</span>
                </div>
                <div class="line-meta-item">
                    <span class="line-meta-label">Quantity</span>
                    <span class="line-meta-val">{{ $item['quantity'] ?? 1 }}</span>
                </div>
            </div>
        </div>
        @endforeach

        <div class="section-label">Invoice Details</div>
        <div class="details">
            <div class="detail-row">
                <span class="detail-key">Invoice ID</span>
                <span class="detail-val">#{{ $invoice->number }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-key">Due Date</span>
                <span class="detail-val">{{ $invoice->dueDate ? \Carbon\Carbon::parse($invoice->dueDate)->format('d M Y') : 'N/A' }}</span>
            </div>
        </div>

        <div class="total-row">
            <span class="total-label">Total Due</span>
            <span class="total-val">₱{{ number_format($invoice->amountToPay, 2) }}</span>
        </div>

        <div class="info-box">
            <div class="info-box-icon">ℹ</div>
            <div class="info-box-text">
                You will be redirected to PayMaya to complete this transaction. Do not close the browser until payment is confirmed.
            </div>
        </div>

        <div class="card-footer">
            <a href="{{ route('checkout', ['invoiceNo' => $invoice->number]) }}" class="btn-primary">
                <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                Proceed to PayMaya
            </a>
        </div>

    </div>

</body>
</html>