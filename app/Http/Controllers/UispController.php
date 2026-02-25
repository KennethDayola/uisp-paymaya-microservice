<?php

namespace App\Http\Controllers;

use App\Services\UispService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UispController extends Controller
{
    public function __construct(
        protected UispService $uispService,
    ) {
    }

    public function registerClient(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'firstName' => ['nullable', 'string'],
            'lastName' => ['nullable', 'string'],
            'clientType' => ['nullable', 'integer'],
            'countryId' => ['nullable', 'integer'],
            'organizationId' => ['nullable', 'integer'],
        ]);

        $response = $this->uispService->registerClient(
            $validated['email'],
            $validated['firstName'] ?? null,
            $validated['lastName'] ?? null,
            $validated['clientType'] ?? 1,
            $validated['countryId'] ?? null,
            $validated['organizationId'] ?? null,
        );

        return response()->json([
            'success' => $response->successful(),
            'status' => $response->status(),
            'data' => $response->json(),
        ], $response->status());
    }
}
