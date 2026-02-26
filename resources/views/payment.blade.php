<!DOCTYPE html>
<html>
<head>
    <title>Payment Confirmation</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f0f0; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 10px; width: 400px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .check { background: #4db6ac; border-radius: 50%; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; color: white; font-size: 24px; }
        table { width: 100%; text-align: left; margin: 20px 0; border-collapse: collapse; }
        td { padding: 6px 0; font-size: 14px; }
        td:last-child { text-align: right; }
        .btn { background: #4db6ac; color: white; border: none; padding: 15px; width: 100%; font-size: 16px; letter-spacing: 1px; cursor: pointer; border-radius: 5px; }
        .cancel { display: block; margin-top: 10px; color: #999; text-decoration: none; font-size: 13px; }
        .note { font-size: 11px; color: #999; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="card">
        <div style="text-align:left; color:#4db6ac; font-weight:bold; margin-bottom:10px;">PM</div>
        <h2 style="margin:0 0 20px">Payment Confirmation</h2>
        <div class="check">✓</div>
        <p style="font-size:14px;">Project1 - Invoice #2023-007</p>
        <p><strong>Please review and confirm your payment</strong></p>
        <div style="border:1px solid #eee; border-radius:8px; padding:20px;">
            <table>
                <tr><td>Amount Due:</td><td>PHP 1,500.00</td></tr>
                <tr><td>Invoice ID</td><td>INV-2023-007</td></tr>
                <tr><td>Customer ID</td><td>CUST-00123</td></tr>
                <tr><td>Description:</td><td>Monthly Service Fee</td></tr>
            </table>
            <p class="note">You will be redirected to PayMaya to complete the payment securely</p>
            <a href="{{ route('payment.start') }}">
                <button class="btn">PROCEED TO PAYMAYA</button>
            </a>
            <a href="#" class="cancel">Cancel Payment</a>
        </div>
    </div>
</body>
</html>