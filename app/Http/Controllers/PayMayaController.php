<?php

namespace App\Http\Controllers;

use App\Services\PayMayaService;
use App\Services\JwtService;
use Illuminate\Http\RedirectResponse;

class PayMayaController extends Controller
{
    protected $payMaya;
    protected JwtService $jwtService;

    public function __construct(PayMayaService $payMaya, JwtService $jwtService)
    {
        $this->payMaya = $payMaya;
        $this->jwtService = $jwtService;
    }

    public function startPayment(): RedirectResponse
    {
        $claims = [
            'sub' => 'invoice-user',
            'invoice_id' => 'INV-2023-007',
        ];

        $token = $this->jwtService->createToken($claims, 3600);

        return redirect()->route('checkout')
            ->withCookie(cookie('auth_token', $token, 60));
    }

    public function checkout()
    {
        $data = [
            'totalAmount' => [
                'value'    => 1500,
                'currency' => 'PHP',
                'details'  => [
                    'subtotal'      => 1500,
                    'discount'      => 0,
                    'tax'           => 0,
                    'shippingFee'   => 0,
                    'serviceCharge' => 0,
                ]
            ],
            'items' => [[
                'name'        => 'Monthly Service Fee',
                'quantity'    => 1,
                'code'        => 'INV-2023-007',
                'description' => 'Monthly Service Fee',
                'amount'      => ['value' => 1500],
                'totalAmount' => ['value' => 1500],
            ]],
            'redirectUrl' => [
                'success' => route('payment.success'),
                'failure' => route('payment.failed'),
                'cancel'  => route('payment.cancelled'),
            ],
            'requestReferenceNumber' => 'INV-2023-007',
        ];

        $response = $this->payMaya->createCheckout($data);

        if (isset($response['redirectUrl'])) {
            return redirect($response['redirectUrl']);
        }

        return back()->with('error', 'Payment failed to initialize. ' . json_encode($response));
    }
}