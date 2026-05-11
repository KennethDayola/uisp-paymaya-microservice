<?php

namespace App\Http\Middleware;

use App\Services\UispService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateUispInvoice
{
    public function __construct(
        protected UispService $uispService
    ) {}
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Ang link na ito kay invalid o expired na.');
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
