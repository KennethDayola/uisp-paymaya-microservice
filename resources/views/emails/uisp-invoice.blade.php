<x-mail::message>
# Your UISP Invoice - {{ $invoiceNumber }} - Due Now

**TOTAL DUE: ₱{{ number_format($totalDue, 2) }}**

@isset($sentAt)
<div style="color:#6b7280; font-size:12px; margin-bottom:16px;">
    {{ $sentAt }}
</div>
@endisset

## Invoice Details

<table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; margin:16px 0;">
    <thead>
        <tr>
            <th align="left" style="border-bottom:1px solid #e5e7eb; font-weight:600; padding-bottom:8px;">
                Description
            </th>
            <th align="right" style="border-bottom:1px solid #e5e7eb; font-weight:600; padding-bottom:8px;">
                Qty
            </th>
            <th align="right" style="border-bottom:1px solid #e5e7eb; font-weight:600; padding-bottom:8px;">
                Amount
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $item)
            <tr>
                <td style="border-bottom:1px solid #f3f4f6; padding:8px 0;">
                    {{ $item['label'] }}
                </td>
                <td align="right" style="border-bottom:1px solid #f3f4f6; padding:8px 0;">
                    {{ number_format($item['quantity'], 0) }}
                </td>
                <td align="right" style="border-bottom:1px solid #f3f4f6; padding:8px 0;">
                    ₱{{ number_format($item['price'], 2) }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<x-mail::button :url="$payUrl">
PAY INVOICE NOW
</x-mail::button>

<div style="margin-top:24px; font-size:14px;">
    <p>
        <strong>Invoice Number:</strong> {{ $invoiceNumber }}<br>
        <strong>Due Date:</strong> {{ $dueDate }}
    </p>

    <p>Thank you for your business.</p>
</div>
</x-mail::message>

