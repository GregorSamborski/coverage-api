<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\PostcodeLookupService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;


class PostcodeController extends Controller
{

    public function show(
        string $postcode,
        PostcodeLookupService $service
    ): JsonResponse {
        $postcode = strtoupper(trim($postcode));
        $postcode = preg_replace('/\s+/', '', $postcode);

        $validator = Validator::make(
            ['postcode' => $postcode],
            [
                'postcode' => [
                    'required',
                    'regex:/^(GIR0AA|(?:[A-Z]{1,2}[0-9][A-Z0-9]?[0-9][A-Z]{2}))$/',
                ],
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid UK postcode format.',
            ], 422);
        }

        $record = $service->lookup($postcode);

        if (!$record) {
            return response()->json([
                'message' => 'Postcode not found.',
            ], 404);
        }

        return response()->json([
            'postcode' => $record->postcode,
            'outcode' => $record->outcode,
            'incode' => $record->incode,
            'country' => $record->country,
            'region' => $record->region,
            'admin_district' => $record->admin_district,
            'lsoa' => $record->lsoa,
            'msoa' => $record->msoa,
            'latitude' => $record->latitude,
            'longitude' => $record->longitude,
            'fetched_at' => $record->fetched_at?->toIso8601String(),
        ]);
    }

}