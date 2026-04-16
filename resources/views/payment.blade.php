<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #f3f5f9; --surface: #ffffff; --border: #e2e8f0;
            --text: #0f172a; --muted: #64748b; --accent: #3b82f6;
            --sidebar-bg: #f8fafc;
        }
        body {
            font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text);
            display: flex; justify-content: center; align-items: center;
            min-height: 100vh; padding: 100px 20px 40px;
        }
        .topbar {
            position: fixed; top: 0; left: 0; right: 0; height: 60px;
            background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; padding: 0 24px; gap: 12px; z-index: 100;
        }
        .topbar-logo-img { height: 26px; width: auto; }
        .topbar-divider { width: 1px; height: 18px; background: var(--border); margin: 0 4px; }
        .topbar-section { font-size: 14px; font-weight: 500; color: var(--muted); }

        .checkout-container {
            display: flex; width: 100%; max-width: 900px;
            background: var(--surface); border-radius: 16px;
            box-shadow: 0 10px 40px rgba(15, 23, 42, 0.08); overflow: hidden;
            border: 1px solid var(--border);
        }
        .main-details { flex: 1.6; padding: 40px; }
        .action-sidebar {
            flex: 1; background: var(--sidebar-bg); padding: 40px;
            border-left: 1px solid var(--border); display: flex; flex-direction: column;
        }
        .header { margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center; }
        .invoice-title { font-weight: 600; font-size: 16px; color: var(--text); }
        .invoice-badge {
            background: #e2e8f0; color: #475569; padding: 4px 10px; border-radius: 6px;
            font-family: 'JetBrains Mono', monospace; font-size: 12px;
        }
        .bill-to { margin-bottom: 36px; }
        .label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--muted); margin-bottom: 8px; font-weight: 600; }
        .customer-name { font-size: 18px; font-weight: 600; }
        .customer-org { font-size: 14px; color: var(--muted); }
        .line-items { margin-bottom: 28px; }
        .item { display: flex; justify-content: space-between; padding: 16px 0; border-bottom: 1px solid var(--border); }
        .item-name { font-weight: 500; font-size: 14px; margin-bottom: 4px; }
        .item-meta { font-size: 12px; color: var(--muted); display: flex; gap: 15px; }
        .item-price { font-family: 'JetBrains Mono', monospace; font-weight: 500; font-size: 14px; }
        .empty-items { padding: 24px 0; color: var(--muted); font-size: 13px; text-align: center; border-bottom: 1px solid var(--border); }
        .dates { display: flex; gap: 40px; margin-top: 20px; flex-wrap: wrap; }
        .date-block div:first-child { font-size: 12px; color: var(--muted); margin-bottom: 4px; }
        .date-block div:last-child { font-size: 14px; font-weight: 500; }
        .date-accent { color: #ef4444; }

        .summary-label { font-size: 14px; font-weight: 500; color: var(--muted); margin-bottom: 10px; }
        .total-amount { font-family: 'JetBrains Mono', monospace; font-size: 44px; font-weight: 600; color: var(--text); line-height: 1; margin-bottom: 20px; }
        .currency { font-size: 20px; color: var(--muted); vertical-align: top; }
        .info-box {
            background: rgba(59, 130, 246, 0.1); border: 1px solid rgba(59, 130, 246, 0.2);
            padding: 16px; border-radius: 8px; font-size: 13px; color: #1d4ed8; line-height: 1.5;
            margin-bottom: auto;
        }
        .btn-primary {
            display: flex; justify-content: center; align-items: center; gap: 8px;
            width: 100%; padding: 16px; background: var(--accent); color: #fff;
            border-radius: 8px; text-decoration: none; font-weight: 500; font-size: 15px;
            transition: background 0.2s ease; margin-top: 30px;
        }
        .btn-primary:hover { background: #2563eb; }
        .btn-primary svg { stroke: currentColor; fill: none; }
        @media (max-width: 768px) {
            body { padding: 100px 16px 32px; }
            .checkout-container { flex-direction: column; }
            .action-sidebar { border-left: none; border-top: 1px solid var(--border); }
        }
    </style>
</head>
<body>
    @php
        $issuedDateValue = property_exists($invoice, 'issuedDate') && $invoice->issuedDate
            ? \Carbon\Carbon::parse($invoice->issuedDate)->format('d M Y')
            : 'N/A';
        $dueDateObject = $invoice->dueDate ? \Carbon\Carbon::parse($invoice->dueDate) : null;
        $dueDateLabel = $dueDateObject ? $dueDateObject->format('d M Y') : 'N/A';
        $isPastDue = $dueDateObject ? $dueDateObject->isPast() : false;
    @endphp

    <div class="topbar">
        <img src="{{ asset('images/uisp-logo.png') }}" alt="UISP" class="topbar-logo-img">
        <div class="topbar-divider"></div>
        <span class="topbar-section">Payment</span>
    </div>

    <div class="checkout-container">
        <div class="main-details">
            <div class="header">
                <div class="invoice-title">Invoice Details</div>
                <div class="invoice-badge">#{{ $invoice->number }}</div>
            </div>

            <div class="bill-to">
                <div class="label">Billed To</div>
                <div class="customer-name">{{ $user->firstName }} {{ $user->lastName }}</div>
                <div class="customer-org">{{ $user->organizationName ?? 'N/A' }}</div>
            </div>

            <div class="line-items">
                <div class="label" style="border-bottom: 1px solid var(--border); padding-bottom: 8px;">Line Items</div>
                @forelse($invoice->items as $item)
                    @php
                        $quantity = $item['quantity'] ?? 1;
                        $unitPrice = (float) ($item['price'] ?? 0);
                        $lineTotal = (float) ($item['total'] ?? ($unitPrice * $quantity));
                    @endphp
                    <div class="item">
                        <div>
                            <div class="item-name">{{ $item['label'] ?? 'Item' }}</div>
                            <div class="item-meta">
                                <span>Qty: {{ $quantity }}</span>
                                <span>Rate: ₱{{ number_format($unitPrice, 2) }}</span>
                            </div>
                        </div>
                        <div class="item-price">₱{{ number_format($lineTotal, 2) }}</div>
                    </div>
                @empty
                    <div class="empty-items">No line items were provided for this invoice.</div>
                @endforelse
            </div>

            <div class="dates">
                <div class="date-block">
                    <div>Date Issued</div>
                    <div>{{ $issuedDateValue }}</div>
                </div>
                <div class="date-block">
                    <div>Due Date</div>
                    <div class="{{ $isPastDue ? 'date-accent' : '' }}">{{ $dueDateLabel }}</div>
                </div>
            </div>
        </div>

        <div class="action-sidebar">
            <div class="summary-label">Amount Due</div>
            <div class="total-amount"><span class="currency">₱</span>{{ number_format($invoice->amountToPay, 2) }}</div>

            <div class="info-box">
                <strong>Almost done.</strong> You will be redirected to PayMaya securely to complete your transaction. Do not close this tab.
            </div>

            <a href="{{ route('checkout', ['invoiceNo' => $invoice->number]) }}" class="btn-primary">
                Proceed to PayMaya
                <svg width="18" height="18" viewBox="0 0 24 24" stroke-width="2">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>
    </div>
</body>
</html>