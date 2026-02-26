<!DOCTYPE html>
<html>
<head>
    <title>Payment Successful</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f0f0; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 10px; width: 400px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .check { background: #4caf50; border-radius: 50%; width: 60px; height: 60px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; color: white; font-size: 30px; }
        h1 { color: #4caf50; font-size: 22px; }
        .details { border: 1px solid #eee; border-radius: 8px; padding: 20px; margin-top: 20px; }
        table { width: 100%; text-align: left; border-collapse: collapse; }
        td { padding: 6px 0; font-size: 14px; }
        td:last-child { text-align: right; }
        .close { color: #999; font-size: 13px; margin-top: 20px; display: block; }
    </style>
</head>
<body>
    <div class="card">
        <div class="check">✓</div>
        <h1>PAYMENT SUCCESSFUL!</h1>
        <p>Your payment for Invoice #2023-07 has processed.</p>
        <div class="details">
            <table>
                <tr><td>Amount Paid:</td><td>PHP 1,500.00</td></tr>
                <tr><td>Invoice ID</td><td>INV-2023-007</td></tr>
                <tr><td>Customer ID</td><td></td></tr>
                <tr><td>Transaction ID:</td><td>PMYM-1A4BC-ADSEEF</td></tr>
                <tr><td>Date:</td><td>2023-10-26</td></tr>
            </table>
        </div>
        <span class="close">You may now close this window</span>
    </div>
</body>
</html>