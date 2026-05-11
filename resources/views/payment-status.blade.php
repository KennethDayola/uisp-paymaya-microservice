<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment</title>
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

            /* Default status (overridden by state classes below) */
            --status:        #1aaa6b;
            --status-bg:     rgba(26,170,107,0.1);
            --status-border: rgba(26,170,107,0.25);
        }

        /* ── State color overrides ───────────────────────────────────── */
        #payment-card.is-failed,
        #payment-card.is-cancelled {
            --status:        #e05252;
            --status-bg:     rgba(224,82,82,0.1);
            --status-border: rgba(224,82,82,0.25);
        }
        #payment-card.is-expired {
            --status:        #f59300;
            --status-bg:     rgba(245,147,0,0.1);
            --status-border: rgba(245,147,0,0.25);
        }

        /* ── State visibility ────────────────────────────────────────── */
        .state-pending,
        .state-success,
        .state-failed,
        .state-expired,
        .state-cancelled { display: none; }

        .is-pending  .state-pending  { display: block; }
        .is-success  .state-success  { display: block; }
        .is-failed   .state-failed   { display: block; }
        .is-expired  .state-expired  { display: block; }
        .is-cancelled .state-cancelled { display: block; }

        /* ── Base ────────────────────────────────────────────────────── */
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

        /* ── Topbar ──────────────────────────────────────────────────── */
        .topbar {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 60px;
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            padding: 0 24px;
            gap: 12px;
            z-index: 100;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .topbar img        { height: 24px; width: auto; padding: 2px 6px; }
        .topbar-divider    { width: 1px; height: 18px; background: var(--border); margin: 0 4px; }
        .topbar-section    { font-size: 14px; font-weight: 500; color: var(--muted); }

        /* ── Card ────────────────────────────────────────────────────── */
        .card {
            width: 100%; max-width: 540px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(15,23,42,0.08);
            animation: slideUp 0.3s ease both;
            margin-top: 8px;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Card header ─────────────────────────────────────────────── */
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
        .status-dot.pulse { animation: pulse 2.5s infinite; }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0.4; }
        }
        .card-title      { font-size: 15px; font-weight: 600; color: var(--text); }
        .card-invoice-id { font-family: var(--mono); font-size: 13px; color: var(--muted); margin-left: auto; }

        /* ── Card body ───────────────────────────────────────────────── */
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
        .status-title {
            font-size: 19px; font-weight: 600;
            color: var(--text); margin-bottom: 10px;
        }
        .status-desc {
            font-size: 14px; color: var(--muted);
            line-height: 1.65; max-width: 340px;
            margin-bottom: 8px;
        }
        .status-hint {
            font-size: 13px; color: var(--muted);
            line-height: 1.6; max-width: 320px;
        }
        .invoice-ref {
            font-family: var(--mono);
            color: var(--label);
        }

        /* ── Pending spinner ─────────────────────────────────────────── */
        .spinner {
            width: 40px; height: 40px;
            border: 3px solid rgba(0,0,0,0.08);
            border-top-color: var(--status);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 16px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .polling-note {
            font-size: 12px;
            color: var(--muted);
            opacity: 0.5;
            margin-top: 8px;
        }

        /* ── Amount block ────────────────────────────────────────────── */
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
        .amount-value {
            font-family: var(--mono);
            font-size: 32px; font-weight: 500;
            color: var(--status);
        }
        .amount-currency {
            font-size: 16px; color: var(--muted);
            font-weight: 400; margin-right: 2px;
        }

        /* ── Detail rows ─────────────────────────────────────────────── */
        .section-label {
            padding: 18px 32px 10px;
            font-size: 11px; font-weight: 600;
            color: var(--muted); letter-spacing: 0.1em;
            text-transform: uppercase;
        }
        .details       { padding: 0 32px 6px; }
        .detail-row {
            display: flex; align-items: center;
            justify-content: space-between;
            padding: 14px 0;
            border-bottom: 1px solid var(--border);
        }
        .detail-row:last-child { border-bottom: none; }
        .detail-key { font-size: 13px; color: var(--muted); }
        .detail-val { font-family: var(--mono); font-size: 13px; color: var(--label); }

        /* ── Footer ──────────────────────────────────────────────────── */
        .card-footer {
            padding: 24px 32px;
            border-top: 1px solid var(--border);
            background: var(--surface2);
            display: flex; flex-direction: column; gap: 12px;
        }
        .footer-note {
            text-align: center;
            font-size: 12px; color: var(--muted);
            margin-top: 2px;
        }

        /* ── Buttons ─────────────────────────────────────────────────── */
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
        .btn-primary:hover  { background: #1a7fff; box-shadow: 0 6px 18px rgba(0,111,255,0.25); transform: translateY(-1px); }
        .btn-primary:active { transform: translateY(0); background: #0053c7; }
        .btn-primary svg {
            width: 16px; height: 16px;
            fill: none; stroke: white;
            stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
        }

        .btn-secondary {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            width: 100%; padding: 15px 20px;
            background: transparent; color: var(--accent);
            font-family: var(--sans);
            font-size: 15px; font-weight: 600;
            border: 1.5px solid var(--accent); border-radius: 8px;
            cursor: pointer; text-decoration: none;
            transition: background 0.15s, color 0.15s, transform 0.1s;
        }
        .btn-secondary:hover  { background: rgba(0,111,255,0.06); transform: translateY(-1px); }
        .btn-secondary:active { transform: translateY(0); }
        .btn-secondary svg {
            width: 16px; height: 16px;
            fill: none; stroke: currentColor;
            stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
        }

        /* ── Responsive ──────────────────────────────────────────────── */
        @media (max-width: 600px) {
            body           { padding: 80px 16px 32px; padding-top: 110px; }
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

    <div class="card" id="payment-card">

        {{-- ── PENDING ───────────────────────────────────────────────────── --}}
        <div class="state-pending">
            <div class="card-header">
                <div class="status-dot"></div>
                <span class="card-title">Verifying Payment…</span>
                <span class="card-invoice-id">Invoice #{{ $invoice->invoice_no ?? 'N/A' }}</span>
            </div>
            <div class="card-body">
                <div class="spinner"></div>
                <div class="status-title">Waiting for confirmation</div>
                <div class="status-desc">We're waiting for your payment to be confirmed. This usually takes a few seconds.</div>
                <div class="polling-note">Checking automatically…</div>
            </div>
        </div>

        {{-- ── SUCCESS ───────────────────────────────────────────────────── --}}
        <div class="state-success">
            <div class="card-header">
                <div class="status-dot pulse"></div>
                <span class="card-title">Payment Successful</span>
                <span class="card-invoice-id">Invoice #<span id="s-invoice-no-header">{{ $invoice->invoice_no ?? 'N/A' }}</span></span>
            </div>
            <div class="card-body">
                <div class="icon-wrap">
                    <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <div class="status-title">Payment confirmed</div>
                <div class="status-desc">
                    Your payment for <span class="invoice-ref">Invoice #<span id="s-invoice-ref">{{ $invoice->invoice_no ?? 'N/A' }}</span></span> has been successfully processed.
                </div>
                <div class="amount-block">
                    <div class="amount-label">Amount Paid</div>
                    <div class="amount-value"><span class="amount-currency">₱</span><span id="s-amount">{{ number_format($payment->total_amount ?? 0, 2) }}</span></div>
                </div>
            </div>
            <div class="section-label">Transaction Details</div>
            <div class="details">
                <div class="detail-row">
                    <span class="detail-key">Transaction ID</span>
                    <span class="detail-val" id="s-checkout-id">{{ $payment->maya_checkout_id ?? 'N/A' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-key">Invoice ID</span>
                    <span class="detail-val">#<span id="s-invoice-no">{{ $invoice->invoice_no ?? 'N/A' }}</span></span>
                </div>
                <div class="detail-row">
                    <span class="detail-key">Date</span>
                    <span class="detail-val" id="s-paid-at">{{ $payment?->paid_at?->format('d M Y') ?? 'N/A' }}</span>
                </div>
            </div>
            <div class="card-footer">
                <a href="https://uisp.exis-inc.com/crm/login" class="btn-primary">
                    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    Go to UISP
                </a>
                <div class="footer-note">You may now close this window</div>
            </div>
        </div>

        {{-- ── FAILED ────────────────────────────────────────────────────── --}}
        <div class="state-failed">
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

        {{-- ── EXPIRED ───────────────────────────────────────────────────── --}}
        <div class="state-expired">
            <div class="card-header">
                <div class="status-dot"></div>
                <span class="card-title">Payment Expired</span>
                <span class="card-invoice-id">Invoice #{{ $invoice->invoice_no ?? 'N/A' }}</span>
            </div>
            <div class="card-body">
                <div class="icon-wrap">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div class="status-title">Checkout session expired</div>
                <div class="status-desc">
                    Your payment session for <span class="invoice-ref">Invoice #{{ $invoice->invoice_no ?? 'N/A' }}</span> has expired. No charges have been made.
                </div>
                <div class="status-hint">Please start a new checkout to complete your payment.</div>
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

        {{-- ── CANCELLED ─────────────────────────────────────────────────── --}}
        <div class="state-cancelled">
            <div class="card-header">
                <div class="status-dot"></div>
                <span class="card-title">Payment Cancelled</span>
                <span class="card-invoice-id">Invoice #{{ $invoice->invoice_no ?? 'N/A' }}</span>
            </div>
            <div class="card-body">
                <div class="icon-wrap">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </div>
                <div class="status-title">Payment was cancelled</div>
                <div class="status-desc">
                    Your payment for <span class="invoice-ref">Invoice #{{ $invoice->invoice_no ?? 'N/A' }}</span> was not completed. No charges have been made to your account.
                </div>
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

    </div>

    <script>
        const invoiceNo  = @json(request()->query('invoiceNo'));
        const statusUrl  = @json(route('payment.status'));
        const card       = document.getElementById('payment-card');
        const POLL_MS    = 3000;
        const MAX_POLLS  = 20;
        let   polls      = 0;

        function setState(state) {
            card.classList.remove('is-pending','is-success','is-failed','is-expired','is-cancelled');
            card.classList.add('is-' + state);
        }

        function fillSuccess(data) {
            document.getElementById('s-amount').textContent            = data.total_amount;
            document.getElementById('s-checkout-id').textContent       = data.maya_checkout_id ?? 'N/A';
            document.getElementById('s-invoice-no').textContent        = data.invoice_no;
            document.getElementById('s-invoice-no-header').textContent = data.invoice_no;
            document.getElementById('s-invoice-ref').textContent       = data.invoice_no;
            document.getElementById('s-paid-at').textContent           = data.paid_at ?? 'N/A';
        }

        function statusToState(status) {
            switch (status) {
                case 'PAYMENT_SUCCESS':   return 'success';
                case 'PAYMENT_FAILED':    return 'failed';
                case 'PAYMENT_EXPIRED':   return 'expired';
                case 'PAYMENT_CANCELLED': return 'cancelled';
                default:                  return 'pending';
            }
        }

        async function checkStatus() {
            try {
                const res  = await fetch(`${statusUrl}?invoiceNo=${encodeURIComponent(invoiceNo)}`);
                const data = await res.json();
                const terminal = ['PAYMENT_SUCCESS','PAYMENT_FAILED','PAYMENT_EXPIRED','PAYMENT_CANCELLED'];

                if (data.status === 'PAYMENT_SUCCESS') fillSuccess(data);

                if (terminal.includes(data.status)) {
                    setState(statusToState(data.status));
                    return;
                }
            } catch (e) { /* network hiccup, keep polling */ }

            polls++;
            if (polls < MAX_POLLS) setTimeout(checkStatus, POLL_MS);
        }

        // Boot — use server-rendered status first to avoid flash
        const initialStatus = @json($payment?->payment_status ?? 'PENDING_PAYMENT');

        if (initialStatus === 'PAYMENT_SUCCESS') {
            setState('success');
        } else if (['PAYMENT_FAILED','PAYMENT_EXPIRED','PAYMENT_CANCELLED'].includes(initialStatus)) {
            setState(statusToState(initialStatus));
        } else {
            setState('pending');
            setTimeout(checkStatus, POLL_MS);
        }
    </script>

</body>
</html>