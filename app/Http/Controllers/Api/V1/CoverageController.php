<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\CoverageService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;


class CoverageController extends Controller
{

  
    public function show(
        string $postcode,
        CoverageService $service
    ): JsonResponse {
        $postcode = strtoupper(
            preg_replace('/\s+/', '', trim($postcode))
        );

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
                'message' => 'Coverage data not found for this postcode.',
            ], 404);
        }

        $pct = fn ($value) => $value !== null
            ? (float) $value
            : null;

        return response()->json([
            'postcode' => $record->postcode,
            'data_period' => $record->data_period,
            'source' => 'ofcom',
            'source_revision' => $record->source_revision,
            'availability_confirmed' => false,

            'coverage' => [
                'superfast_pct' => $pct($record->sfbb_pct),
                'ultrafast_100_pct' => $pct($record->ufbb_100_pct),
                'ultrafast_300_pct' => $pct($record->ufbb_300_pct),
                'gigabit_pct' => $pct($record->gigabit_pct),
                'nga_pct' => $pct($record->nga_pct),
            ],

            'speed_ranges' => [
                '0_2_mbps_pct' => $pct($record->speed_0_2_pct),
                '2_5_mbps_pct' => $pct($record->speed_2_5_pct),
                '5_10_mbps_pct' => $pct($record->speed_5_10_pct),
                '10_30_mbps_pct' => $pct($record->speed_10_30_pct),
                '30_300_mbps_pct' => $pct($record->speed_30_300_pct),
                '300_plus_mbps_pct' => $pct($record->speed_300_plus_pct),
            ],

            'unable_to_receive' => [
                '2_mbps_pct' => $pct($record->unable_2_pct),
                '5_mbps_pct' => $pct($record->unable_5_pct),
                '10_mbps_pct' => $pct($record->unable_10_pct),
                '30_mbps_pct' => $pct($record->unable_30_pct),
                'decent_fixed_or_fwa_pct' => $pct(
                    $record->unable_decent_fixed_fwa_pct
                ),
            ],

            'fixed_wireless' => [
                'decent_broadband_pct' => $pct($record->decent_fwa_pct),
            ],
        ]);
    }


}