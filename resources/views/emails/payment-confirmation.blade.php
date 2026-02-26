@component('mail::message')

# Payment Confirmed - Invoice INV-2023-007

Thank you for your payment!

@component('mail::panel')
**Amount Paid:** PHP 1,500.00  
**Invoice ID:** INV-2023-007  
**Transaction ID:** PMYM-1A4BC-ADSEEF  
**Date:** October 26, 2023
@endcomponent

If you did not make this payment or believe this email was sent in error, please contact our support team.

Thanks,<br>
{{ config('app.name') }}

@endcomponent

