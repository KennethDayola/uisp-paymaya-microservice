<x-mail::message>
# Payment Confirmed

**Invoice Number:** {{ $invoiceNumber }}  
**Date:** {{ now()->toDayDateTimeString() }}

Thank you for your payment!

We have received your payment.

Please be aware that your receipt might be slightly delayed due to internal processing. Thank you for your patience.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
