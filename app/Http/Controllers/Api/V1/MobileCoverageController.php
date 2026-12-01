<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\MobileCoverageLookupService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class MobileCoverageController extends Controller
{
    public function show(
        string $postcode,
        MobileCoverageLookupService $service
    ): JsonResponse {
        $postcode = preg_replace('/\s+/', '', strtoupper($postcode));

        if (!preg_match('/^(GIR0AA|(?:[A-Z]{1,2}[0-9][A-Z0-9]?[0-9][A-Z]{2}))$/', $postcode)) {
            return response()->json([
                'message' => 'Invalid UK postcode format.',
            ], 422);
        }

        try {
            $record = $service->lookup($postcode);
        } catch (HttpExceptionInterface $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->getStatusCode());
        }

        return response()->json([
            'postcode' => $record->postcode,
            'availability' => $record->payload['Availability'],
            'fetched_at' => $record->fetched_at->toIso8601String(),
        ]);
    }
}