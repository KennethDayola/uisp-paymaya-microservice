<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/payment.css') }}">
    <style>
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

        .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid rgba(255,255,255,0.1);
            border-top-color: #1aaa6b;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 16px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .polling-note {
            font-size: 12px;
            color: rgba(255,255,255,0.35);
            margin-top: 8px;
        }
    </style>
</head>
<body>

    <div class="topbar">
        <img src="{{ asset('images/uisp-logo.png') }}" alt="UISP" style="height: 24px; padding: 2px 6px;">
        <div class="topbar-divider"></div>
        <span class="topbar-section">Payment</span>
    </div>

    <div class="card" id="payment-card" style="margin-top: 8px;">

        {{-- ── PENDING ───────────────────────────────────────────────────── --}}
        <div class="state-pending">
            <style>:root { --status: #1aaa6b; --status-bg: rgba(26,170,107,0.1); --status-border: rgba(26,170,107,0.25); }</style>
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
            <style>:root { --status: #1aaa6b; --status-bg: rgba(26,170,107,0.1); --status-border: rgba(26,170,107,0.25); }</style>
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
                <a href="{{ url('/payment') }}" class="btn-primary">
                    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    Go to UISP
                </a>
                <div class="footer-note">You may now close this window</div>
            </div>
        </div>

        {{-- ── FAILED ────────────────────────────────────────────────────── --}}
        <div class="state-failed">
            <style>:root { --status: #e05252; --status-bg: rgba(224,82,82,0.1); --status-border: rgba(224,82,82,0.25); }</style>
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
                <a href="{{ url('/payment') }}" class="btn-secondary">
                    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    Go to UISP
                </a>
            </div>
        </div>

        {{-- ── EXPIRED ───────────────────────────────────────────────────── --}}
        <div class="state-expired">
            <style>:root { --status: #f59300; --status-bg: rgba(245,147,0,0.1); --status-border: rgba(245,147,0,0.25); }</style>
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
                <a href="{{ url('/payment') }}" class="btn-secondary">
                    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    Go to UISP
                </a>
            </div>
        </div>

        {{-- ── CANCELLED ─────────────────────────────────────────────────── --}}
        <div class="state-cancelled">
            <style>:root { --status: #f59300; --status-bg: rgba(245,147,0,0.1); --status-border: rgba(245,147,0,0.25); }</style>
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
                <a href="{{ url('/payment') }}" class="btn-secondary">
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
            document.getElementById('s-amount').textContent         = data.total_amount;
            document.getElementById('s-checkout-id').textContent    = data.maya_checkout_id ?? 'N/A';
            document.getElementById('s-invoice-no').textContent     = data.invoice_no;
            document.getElementById('s-invoice-no-header').textContent = data.invoice_no;
            document.getElementById('s-invoice-ref').textContent    = data.invoice_no;
            document.getElementById('s-paid-at').textContent        = data.paid_at ?? 'N/A';
        }

        function statusToState(status) {
            switch (status) {
                case 'PAYMENT_SUCCESS':  return 'success';
                case 'PAYMENT_FAILED':   return 'failed';
                case 'PAYMENT_EXPIRED':  return 'expired';
                case 'PAYMENT_CANCELLED': return 'cancelled';
                default:                 return 'pending';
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

                polls++;
                if (polls < MAX_POLLS) setTimeout(checkStatus, POLL_MS);

            } catch (e) {
                polls++;
                if (polls < MAX_POLLS) setTimeout(checkStatus, POLL_MS);
            }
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