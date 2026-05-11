<?php

namespace App\Http\Middleware;

use App\Services\UispService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pay-by-invoice URL without Laravel signed URLs (e.g. UISP email templates with invoice number only).
 */
class ValidateUispInvoicePublic
{
    public function __construct(
        protected UispService $uispService
    ) {}

    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('services.uisp.enable_public_invoice_pay_route', true)) {
            abort(404);
        }

        $invoiceNo = (string) $request->route('invoiceNo', '');
        $context = $this->uispService->resolveInvoicePayContext($invoiceNo);

        if ($context === null) {
            abort(404, 'Invalid Invoice or User.');
        }

        $request->attributes->add($context);

        return $next($request);
    }
}
