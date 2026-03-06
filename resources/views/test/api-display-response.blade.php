<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
        <h1>This is values</h1>
        <h1>User & Invoice Details</h1>

        <div style="margin-bottom: 2rem;">
            <h2>User Information</h2>
            <ul>
                <li><strong>ID:</strong> {{ $user->id }}</li>
                <li><strong>Name:</strong> {{ $user->firstName }} {{ $user->lastName }}</li>
                <li><strong>Company:</strong> {{ $user->companyName ?? 'N/A' }}</li>
                <li><strong>Email:</strong> {{ $user->email ?? 'N/A' }}</li>
            </ul>
        </div>

        <div>
            <h2>Invoice Information</h2>
            <ul>
                <li><strong>ID:</strong> {{ $invoice->id }}</li>
                <li><strong>Number:</strong> {{ $invoice->number }}</li>
                <li><strong>Total:</strong> {{ number_format($invoice->total, 2) }}</li>
                <li><strong>Amount to Pay:</strong> {{ number_format($invoice->amountToPay, 2) }}</li>
                <li><strong>Due Date:</strong> {{ $invoice->dueDate ? \Carbon\Carbon::parse($invoice->dueDate)->format('M d, Y') : 'N/A' }}</li>
            </ul>

            @if(!empty($invoice->items))
                <h3>Invoice Items</h3>
                <table border="1" cellpadding="5" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->items as $item)
                        <tr>
                            <td>{{ $item['label'] ?? 'Item' }}</td>
                            <td>{{ $item['quantity'] ?? 1 }}</td>
                            <td>{{ number_format($item['price'] ?? 0, 2) }}</td>
                            <td>{{ number_format($item['total'] ?? 0, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
</body>
</html>