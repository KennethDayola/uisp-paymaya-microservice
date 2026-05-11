<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Already Paid</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:       #eef0f4;
            --surface:  #ffffff;
            --surface2: #f8f9fb;
            --border:   #e2e5ec;
            --accent:   #006fff;
            --text:     #1c2030;
            --muted:    #8a91a8;
            --label:    #4a5270;
            --sans:     'Inter', sans-serif;
            --mono:     'JetBrains Mono', monospace;
            --status:        #1aaa6b;
            --status-bg:     rgba(26, 170, 107, 0.1);
            --status-border: rgba(26, 170, 107, 0.25);
        }

        body {
            font-family: var(--sans);
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
            padding-top: 130px;
        }

        .topbar {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 60px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            padding: 0 24px;
            gap: 12px;
            z-index: 100;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .topbar img { height: 26px !important; padding: 0 !important; width: auto; }
        .topbar-divider { width: 1px; height: 18px; background: var(--border); margin: 0 4px; }
        .topbar-section { font-size: 14px; font-weight: 500; color: var(--muted); }

        .card {
            width: 100%; max-width: 540px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(15, 23, 42, 0.08);
            animation: slideUp 0.3s ease both;
            margin-top: 8px;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .card-header {
            padding: 20px 32px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 12px;
            background: var(--surface2);
        }
        .status-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: var(--status);
            box-shadow: 0 0 6px var(--status);
            flex-shrink: 0;
        }
        .card-title      { font-size: 15px; font-weight: 600; color: var(--text); }
        .card-invoice-id { font-family: var(--mono); font-size: 13px; color: var(--muted); margin-left: auto; }

        .card-body {
            padding: 44px 32px 36px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            border-bottom: 1px solid var(--border);
        }
        .icon-wrap {
            width: 64px; height: 64px;
            border-radius: 50%;
            background: var(--status-bg);
            border: 1px solid var(--status-border);
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 20px;
        }
        .icon-wrap svg {
            width: 28px; height: 28px;
            stroke: var(--status);
            fill: none;
            stroke-width: 2.5;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .status-title { font-size: 19px; font-weight: 600; color: var(--text); margin-bottom: 10px; }
        .status-desc  { font-size: 14px; color: var(--muted); line-height: 1.65; max-width: 340px; margin-bottom: 8px; }
        .invoice-ref  { font-family: var(--mono); color: var(--label); }

        .amount-block {
            margin-top: 32px;
            padding: 16px 28px;
            background: var(--status-bg);
            border: 1px solid var(--status-border);
            border-radius: 10px;
            text-align: center;
        }
        .amount-label {
            font-size: 11px; font-weight: 500;
            color: var(--muted); letter-spacing: 0.1em;
            text-transform: uppercase; margin-bottom: 6px;
        }
        .amount-value    { font-family: var(--mono); font-size: 32px; font-weight: 500; color: var(--status); }
        .amount-currency { font-size: 16px; color: var(--muted); font-weight: 400; margin-right: 2px; }

        .section-label {
            padding: 18px 32px 10px;
            font-size: 11px; font-weight: 600;
            color: var(--muted); letter-spacing: 0.1em;
            text-transform: uppercase;
        }
        .details { padding: 0 32px 6px; }
        .detail-row {
            display: flex; align-items: center;
            justify-content: space-between;
            padding: 14px 0;
            border-bottom: 1px solid var(--border);
        }
        .detail-row:last-child { border-bottom: none; }
        .detail-key { font-size: 13px; color: var(--muted); }
        .detail-val  { font-family: var(--mono); font-size: 13px; color: var(--label); }

        .card-footer {
            padding: 24px 32px;
            border-top: 1px solid var(--border);
            background: var(--surface2);
            display: flex; flex-direction: column; gap: 12px;
        }
        .footer-note { text-align: center; font-size: 12px; color: var(--muted); margin-top: 2px; }

        .btn-primary {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            width: 100%; padding: 15px 20px;
            background: var(--accent); color: white;
            font-family: var(--sans);
            font-size: 15px; font-weight: 600;
            border: none; border-radius: 8px;
            cursor: pointer; text-decoration: none;
            transition: background 0.15s, transform 0.1s, box-shadow 0.15s;
            letter-spacing: 0.02em;
        }
        .btn-primary:hover {
            background: #1a7fff;
            box-shadow: 0 6px 18px rgba(0,111,255,0.25);
            transform: translateY(-1px);
        }
        .btn-primary:active { transform: translateY(0); background: #0053c7; }
        .btn-primary svg {
            width: 16px; height: 16px;
            fill: none; stroke: white;
            stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
        }

        @media (max-width: 600px) {
            body { padding: 80px 16px 32px; padding-top: 110px; }
            .card-header   { padding: 18px 24px; }
            .card-body     { padding: 36px 24px 28px; }
            .section-label { padding: 16px 24px 8px; }
            .details       { padding: 0 24px 6px; }
            .card-footer   { padding: 20px 24px; }
        }
    </style>
</head>
<body>

    <div class="topbar">
        <img src="{{ asset('images/uisp-logo.png') }}" alt="UISP">
        <div class="topbar-divider"></div>
        <span class="topbar-section">Payment</span>
    </div>

    <div class="card">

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
                <div class="amount-value"><span class="amount-currency">?</span>{{ number_format($payment->total_amount ?? 0, 2) }}</div>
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
            <a href="https://uisp.exis-inc.com/crm/login" class="btn-primary">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Go to UISP
            </a>
            <div class="footer-note">No further action required</div>
        </div>

    </div>

</body>
</html>